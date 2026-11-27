<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire;

use Base\Tenant\Facades\EmailCode;
use Base\Tenant\Facades\Security;
use Base\Tenant\Facades\Tenant;
use Base\Tenant\Models\Account;
use Base\Tenant\Models\Role;
use Base\Tenant\Security\SecurityPolicySettings;
use Base\Tenant\Security\SecurityRule;
use Base\Tenant\Support\IpRange;
use Base\Tenant\Support\Module;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * The account's own security rules.
 *
 * The screen's job is not only to save them: it is to stop an administrator
 * saving a rule that locks their account out. Both guards below exist because
 * the failure they prevent has no recovery path from inside the product.
 */
#[Layout('base-tenant::layouts.app')]
class SecurityPolicyManager extends Component
{
    public bool $requireTwoFactor = false;

    public int $twoFactorGraceHours = 72;

    /** One per line, as typed. */
    public string $allowedEmailDomains = '';

    public string $ipMode = SecurityPolicySettings::IP_OFF;

    /** One per line, as typed. */
    public string $ipAllowlist = '';

    public int $sessionTimeoutMinutes = 0;

    /**
     * Sign-in rules as edited: one row per rule. Tri-state fields use '' for
     * "inherit", and a user rule is typed by email and stored by key.
     *
     * @var array<int, array{
     *     scope: string,
     *     target: string,
     *     login_method: string,
     *     second_factor_required: string,
     *     allowed_methods: array<int, string>,
     *     grace_days: string,
     *     skip_email_verification: string
     * }>
     */
    public array $rules = [];

    public function mount(): void
    {
        Module::ensure(Module::SECURITY);

        abort_unless(Auth::user()->hasPermission('security.view'), 403);

        $policy = Security::for($this->account());

        $this->requireTwoFactor = $policy->requireTwoFactor;
        $this->twoFactorGraceHours = $policy->twoFactorGraceHours;
        $this->allowedEmailDomains = implode("\n", $policy->allowedEmailDomains);
        $this->ipMode = $policy->ipMode;
        $this->ipAllowlist = implode("\n", $policy->ipAllowlist);
        $this->sessionTimeoutMinutes = $policy->sessionTimeoutMinutes;
        $this->rules = array_map(fn (array $rule): array => $this->ruleToRow($rule), $policy->rules);
    }

    public function render(): View
    {
        return view('base-tenant::livewire.security-policy-manager', [
            'canUpdate' => Auth::user()->hasPermission('security.update'),
            'currentIp' => request()->ip(),
            'membersWithoutTwoFactor' => $this->membersWithoutTwoFactor(),
            'userTypes' => Security::userTypes(),
            'roles' => $this->roleOptions(),
            'emailCodesEnabled' => EmailCode::enabled(),
        ]);
    }

    public function addRule(): void
    {
        abort_unless(Auth::user()->hasPermission('security.update'), 403);

        $this->rules[] = [
            'scope' => Security::userTypes() !== [] ? SecurityRule::SCOPE_USER_TYPE : SecurityRule::SCOPE_ROLE,
            'target' => '',
            'login_method' => '',
            'second_factor_required' => '',
            'allowed_methods' => [],
            'grace_days' => '',
            'skip_email_verification' => '',
        ];
    }

    public function removeRule(int $index): void
    {
        abort_unless(Auth::user()->hasPermission('security.update'), 403);

        unset($this->rules[$index]);

        $this->rules = array_values($this->rules);
    }

    public function save(): void
    {
        abort_unless(Auth::user()->hasPermission('security.update'), 403);

        $domains = Security::normalizeDomains($this->lines($this->allowedEmailDomains));
        $allowlist = $this->lines($this->ipAllowlist);

        $this->resetValidation();

        $invalid = array_values(array_filter(
            $allowlist,
            fn (string $entry): bool => ! IpRange::isValidEntry($entry)
        ));

        if ($invalid !== []) {
            $this->addError('ipAllowlist', __('base-tenant::security.errors.invalid_entries', [
                'entries' => implode(', ', $invalid),
            ]));

            return;
        }

        // The guard that matters. Switching to `enforce` from an address the
        // list does not cover locks the account out of its own product, and
        // there is no way back from inside it.
        if ($this->ipMode === SecurityPolicySettings::IP_ENFORCE
            && $allowlist !== []
            && ! IpRange::matchesAny((string) request()->ip(), $allowlist)) {
            $this->addError('ipAllowlist', __('base-tenant::security.errors.would_lock_you_out', [
                'ip' => (string) request()->ip(),
            ]));

            return;
        }

        $rules = $this->rulesFromRows();

        if ($rules === null) {
            return;
        }

        Security::update($this->account(), [
            'rules' => $rules,
            'requireTwoFactor' => $this->requireTwoFactor,
            'twoFactorGraceHours' => max(0, $this->twoFactorGraceHours),
            'allowedEmailDomains' => $domains,
            'ipMode' => $this->ipMode,
            'ipAllowlist' => $allowlist,
            'sessionTimeoutMinutes' => max(0, $this->sessionTimeoutMinutes),
        ]);

        $this->allowedEmailDomains = implode("\n", $domains);
        $this->ipAllowlist = implode("\n", $allowlist);

        Flux::toast(text: __('base-tenant::security.saved'), variant: 'success');
    }

    /**
     * Add the address this request came from, so the usual way of filling the
     * list does not require the administrator to know their own public IP.
     */
    public function addCurrentIp(): void
    {
        abort_unless(Auth::user()->hasPermission('security.update'), 403);

        $entries = $this->lines($this->ipAllowlist);
        $ip = (string) request()->ip();

        if (! in_array($ip, $entries, true)) {
            $entries[] = $ip;
        }

        $this->ipAllowlist = implode("\n", $entries);
    }

    /**
     * How many people would be shut out the moment the grace period ends.
     * Showing the number before saving is the difference between a considered
     * decision and a surprise.
     */
    protected function membersWithoutTwoFactor(): int
    {
        return $this->account()
            ->users()
            ->whereNull('two_factor_confirmed_at')
            ->count();
    }

    /**
     * Turn the edited rows into rules, or add an error per bad row and return
     * null. A user rule is typed as an email and must belong to the account.
     *
     * @return array<int, array<string, mixed>>|null
     */
    protected function rulesFromRows(): ?array
    {
        $rules = [];
        $valid = true;

        foreach ($this->rules as $index => $row) {
            $target = trim((string) ($row['target'] ?? ''));

            if (($row['scope'] ?? '') === SecurityRule::SCOPE_USER && $target !== '') {
                $user = $this->account()->users()->where('email', mb_strtolower($target))->first();

                if ($user === null) {
                    $this->addError("rules.{$index}.target", __('base-tenant::security.rules.errors.unknown_user', ['email' => $target]));
                    $valid = false;

                    continue;
                }

                $target = (string) $user->getKey();
            }

            try {
                $rules[] = SecurityRule::fromArray([
                    'scope' => $row['scope'] ?? '',
                    'target' => $target,
                    'login_method' => $row['login_method'] ?? '',
                    'second_factor_required' => $row['second_factor_required'] ?? '',
                    'allowed_methods' => ($row['allowed_methods'] ?? []) === [] ? null : $row['allowed_methods'],
                    'grace_days' => $row['grace_days'] ?? '',
                    'skip_email_verification' => $row['skip_email_verification'] ?? '',
                ])->toArray();
            } catch (InvalidArgumentException) {
                $this->addError("rules.{$index}.target", __('base-tenant::security.rules.errors.invalid'));
                $valid = false;
            }
        }

        return $valid ? $rules : null;
    }

    /**
     * @param  array<string, mixed>  $rule
     * @return array{
     *     scope: string,
     *     target: string,
     *     login_method: string,
     *     second_factor_required: string,
     *     allowed_methods: array<int, string>,
     *     grace_days: string,
     *     skip_email_verification: string
     * }
     */
    protected function ruleToRow(array $rule): array
    {
        $target = (string) ($rule['target'] ?? '');

        if (($rule['scope'] ?? '') === SecurityRule::SCOPE_USER && $target !== '') {
            $target = (string) ($this->account()->users()->whereKey($target)->value('email') ?? $target);
        }

        $flag = fn (mixed $value): string => $value === null ? '' : ($value ? '1' : '0');

        return [
            'scope' => (string) ($rule['scope'] ?? SecurityRule::SCOPE_ROLE),
            'target' => $target,
            'login_method' => (string) ($rule['login_method'] ?? ''),
            'second_factor_required' => $flag($rule['second_factor_required'] ?? null),
            'allowed_methods' => (array) ($rule['allowed_methods'] ?? []),
            'grace_days' => isset($rule['grace_days']) ? (string) $rule['grace_days'] : '',
            'skip_email_verification' => $flag($rule['skip_email_verification'] ?? null),
        ];
    }

    /** @return array<string, string> name => label */
    protected function roleOptions(): array
    {
        $roleClass = config('base-tenant.models.role', Role::class);

        return $roleClass::query()
            ->assignable()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Role $role): array => [$role->name => $role->label])
            ->all();
    }

    /** @return array<int, string> */
    protected function lines(string $value): array
    {
        return array_values(array_filter(array_map(
            'trim',
            preg_split('/[\r\n,]+/', $value) ?: []
        ), fn (string $line): bool => $line !== ''));
    }

    protected function account(): Account
    {
        $account = Tenant::current();

        abort_if($account === null, 404);

        return $account;
    }
}
