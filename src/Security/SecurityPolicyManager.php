<?php

declare(strict_types=1);

namespace Base\Tenant\Security;

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Models\Account;
use Base\Tenant\Models\User;
use Base\Tenant\Services\ActivityLogService;
use Base\Tenant\Support\IpRange;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Reads and applies the security rules of an account.
 *
 * Everything that enforces a rule -- three middleware, the invitation service,
 * the screen -- asks this class rather than reading settings itself, so a rule
 * has one interpretation and not four slightly different ones.
 */
class SecurityPolicyManager
{
    /**
     * Policies already read this request, by account. Three middleware and a
     * screen ask for the same policy on every request; without this each ask
     * is a query against `settings`, and Livewire updates pay it several
     * times over.
     *
     * The manager is a singleton, so under Octane or a queue worker this
     * would outlive the request: the provider clears it when a request or a
     * job starts (`registerSecurityPolicyLifecycle()`).
     *
     * @var array<string, SecurityPolicySettings>
     */
    protected array $resolved = [];

    /** @var (Closure(User, Account|null): (string|null))|null */
    protected ?Closure $userTypeResolver = null;

    /** @var (Closure(Account): (Account|null))|null */
    protected ?Closure $ruleAccountResolver = null;

    /**
     * User types the host offers on the security screen: key => translation key.
     *
     * @var array<string, string>
     */
    protected array $userTypes = [];

    public function for(?Account $account = null): SecurityPolicySettings
    {
        $account ??= Tenant::current();

        if ($account === null) {
            // No account in context means no customer rules to apply. The
            // permissive default is deliberate: the alternative would refuse
            // requests during sign-up and in console work.
            return new SecurityPolicySettings;
        }

        return $this->resolved[(string) $account->getKey()]
            ??= SecurityPolicySettings::for($account);
    }

    /**
     * Drop what was read, for the next caller to read afresh. `update()` does
     * this itself; a host writing the `security` settings group directly has
     * to.
     */
    public function forget(?Account $account = null): void
    {
        if ($account === null) {
            $this->resolved = [];

            return;
        }

        unset($this->resolved[(string) $account->getKey()]);
    }

    public function enabled(): bool
    {
        return (bool) config('base-tenant.security.enabled', true);
    }

    // -----------------------------------------------------------------
    // Two factor
    // -----------------------------------------------------------------

    /**
     * Whether the account-wide rule asks everybody for a second factor. A
     * narrower rule can still ask, or exempt, one person: that answer is
     * `requiresTwoFactorFor()`.
     */
    public function requiresTwoFactor(?Account $account = null): bool
    {
        return $this->enabled() && $this->for($account)->requireTwoFactor;
    }

    public function requiresTwoFactorFor(User $user, ?Account $account = null): bool
    {
        return $this->enabled() && $this->ruleFor($user, $account)->secondFactorRequired;
    }

    /**
     * When this user stops being allowed in without a second factor.
     *
     * Counted from `two_factor_required_from`, stamped when the rule was
     * switched on. Neither obvious alternative works: `created_at` hands
     * somebody who has used the product for a year a deadline already in the
     * past, and counting from "now" means the deadline never arrives.
     */
    public function twoFactorDeadlineFor(User $user, ?Account $account = null): CarbonInterface
    {
        $graceHours = $this->ruleFor($user, $account)->graceHours;

        $from = $user->two_factor_required_from ?? $user->created_at ?? now();

        return Carbon::parse($from)->addHours(max(0, $graceHours));
    }

    // -----------------------------------------------------------------
    // Sign-in rules
    // -----------------------------------------------------------------

    /**
     * Tell the package what kind of user somebody is: `guest`, `owner`,
     * `staff`... The package has no opinion; rules with the `user_type` scope
     * only match when the host answers.
     *
     * @param  Closure(User, Account|null): (string|null)  $resolver
     */
    public function resolveUserTypeUsing(Closure $resolver): void
    {
        $this->userTypeResolver = $resolver;
    }

    /**
     * Read the rules of another account than the user's own, for hosts whose
     * accounts nest: a sub-account usually follows the rules its parent set.
     * Returning null keeps the account given.
     *
     * @param  Closure(Account): (Account|null)  $resolver
     */
    public function resolveRuleAccountUsing(Closure $resolver): void
    {
        $this->ruleAccountResolver = $resolver;
    }

    /**
     * The user types offered on the security screen, key => translation key.
     *
     * @param  array<string, string>  $types
     */
    public function registerUserTypes(array $types): void
    {
        $this->userTypes = [...$this->userTypes, ...$types];
    }

    /** @return array<string, string> */
    public function userTypes(): array
    {
        return $this->userTypes;
    }

    public function userTypeOf(User $user, ?Account $account = null): ?string
    {
        if ($this->userTypeResolver === null) {
            return null;
        }

        return ($this->userTypeResolver)($user, $account);
    }

    /**
     * The rules stored for an account, on top of the installation defaults in
     * `base-tenant.security.default_rules`. A stored rule replaces a default
     * with the same scope and target; it does not merge with it.
     *
     * @return array<int, SecurityRule>
     */
    public function rules(?Account $account = null): array
    {
        $rules = [];

        foreach ((array) config('base-tenant.security.default_rules', []) as $rule) {
            $parsed = SecurityRule::fromArray((array) $rule);
            $rules[$parsed->identity()] = $parsed;
        }

        if ($account !== null) {
            foreach ($this->for($account)->rules as $rule) {
                $parsed = SecurityRule::fromArray((array) $rule);
                $rules[$parsed->identity()] = $parsed;
            }
        }

        return array_values($rules);
    }

    /**
     * The sign-in rule for one person, resolved user > role > user type >
     * account: each matching rule overrides only the fields it sets.
     *
     * The account defaults to the one in context and then to the user's own,
     * because the sign-in screen asks before there is any context. The
     * account-wide base is what `requireTwoFactor` and `twoFactorGraceHours`
     * say, so an installation that never writes a rule behaves exactly as it
     * did before rules existed.
     */
    public function ruleFor(User $user, ?Account $account = null): ResolvedSecurityRule
    {
        $account ??= Tenant::current() ?? $user->account;

        $ruleAccount = $account !== null && $this->ruleAccountResolver !== null
            ? (($this->ruleAccountResolver)($account) ?? $account)
            : $account;

        $policy = $ruleAccount !== null ? $this->for($ruleAccount) : new SecurityPolicySettings;

        $resolved = [
            'login_method' => SecurityRule::LOGIN_PASSWORD,
            'second_factor_required' => $policy->requireTwoFactor,
            'allowed_methods' => [SecurityRule::METHOD_TOTP],
            'grace_hours' => $policy->twoFactorGraceHours,
            'skip_email_verification' => false,
        ];

        $applied = [];

        foreach ($this->matchingRules($user, $account, $ruleAccount) as $rule) {
            $applied[] = $rule->identity();

            $resolved['login_method'] = $rule->loginMethod ?? $resolved['login_method'];
            $resolved['second_factor_required'] = $rule->secondFactorRequired ?? $resolved['second_factor_required'];
            $resolved['allowed_methods'] = $rule->allowedMethods ?? $resolved['allowed_methods'];
            $resolved['skip_email_verification'] = $rule->skipEmailVerification ?? $resolved['skip_email_verification'];

            if ($rule->graceDays !== null) {
                $resolved['grace_hours'] = $rule->graceDays * 24;
            }
        }

        return new ResolvedSecurityRule(
            loginMethod: $resolved['login_method'],
            secondFactorRequired: $resolved['second_factor_required'],
            allowedMethods: $resolved['allowed_methods'],
            graceHours: $resolved['grace_hours'],
            skipEmailVerification: $resolved['skip_email_verification'],
            appliedScopes: $applied,
        );
    }

    /**
     * The rules that apply to this user, least specific first, so that laying
     * them over each other in order leaves the most specific one on top.
     * Among several roles the first rule listed wins.
     *
     * @return array<int, SecurityRule>
     */
    protected function matchingRules(User $user, ?Account $account, ?Account $ruleAccount): array
    {
        $rules = $this->rules($ruleAccount);

        if ($rules === []) {
            return [];
        }

        $userType = $this->userTypeOf($user, $account);
        $roles = $account !== null ? $user->rolesForAccount($account)->pluck('name')->all() : [];

        $byScope = [
            SecurityRule::SCOPE_ACCOUNT => [],
            SecurityRule::SCOPE_USER_TYPE => [],
            SecurityRule::SCOPE_ROLE => [],
            SecurityRule::SCOPE_USER => [],
        ];

        foreach ($rules as $rule) {
            $matches = match ($rule->scope) {
                SecurityRule::SCOPE_ACCOUNT => true,
                SecurityRule::SCOPE_USER_TYPE => $userType !== null && $rule->target === $userType,
                SecurityRule::SCOPE_ROLE => in_array($rule->target, $roles, true),
                SecurityRule::SCOPE_USER => $rule->target === (string) $user->getKey(),
            };

            if ($matches) {
                $byScope[$rule->scope][] = $rule;
            }
        }

        $byScope[SecurityRule::SCOPE_ROLE] = array_reverse($byScope[SecurityRule::SCOPE_ROLE]);

        return array_merge(...array_values($byScope));
    }

    /**
     * Validate and normalise rules typed on a screen or passed by a host.
     *
     * @param  array<int, array<string, mixed>>  $rules
     * @return array<int, array<string, mixed>>
     */
    public function normalizeRules(array $rules): array
    {
        $normalized = [];

        foreach ($rules as $rule) {
            $parsed = SecurityRule::fromArray((array) $rule);
            $normalized[$parsed->identity()] = $parsed->toArray();
        }

        return array_values($normalized);
    }

    /**
     * Start the clock for everybody already in the account.
     *
     * Called when the rule is switched on. Only stamps users who have no
     * timestamp yet, so switching the rule off and on again does not hand
     * somebody a fresh grace period they already used.
     */
    public function startTwoFactorClock(Account $account): void
    {
        User::query()
            ->whereNull('two_factor_required_from')
            ->where(fn ($query) => $query
                ->where('account_id', $account->getKey())
                ->orWhereHas('accounts', fn ($accounts) => $accounts->whereKey($account->getKey())))
            ->update(['two_factor_required_from' => now()]);
    }

    /**
     * Start the clock for one user joining an account that already has the
     * rule on.
     *
     * Without this, somebody invited on Friday into an account that switched
     * the rule on Monday would fall back to `created_at` and be overdue on
     * their first request, with no grace period at all. Never re-stamps: a
     * user who already has a deadline keeps it.
     */
    public function startTwoFactorClockFor(User $user, Account $account): void
    {
        if ($user->two_factor_required_from !== null) {
            return;
        }

        if (! $this->requiresTwoFactorFor($user, $account)) {
            return;
        }

        $user->forceFill(['two_factor_required_from' => now()])->save();
    }

    /**
     * Start the clock for everybody a narrower rule now covers. Called when
     * the rules change; like `startTwoFactorClock()` it never re-stamps.
     */
    public function startTwoFactorClockForCoveredUsers(Account $account): void
    {
        User::query()
            ->whereNull('two_factor_required_from')
            ->where(fn ($query) => $query
                ->where('account_id', $account->getKey())
                ->orWhereHas('accounts', fn ($accounts) => $accounts->whereKey($account->getKey())))
            ->chunkById(200, function ($users) use ($account): void {
                foreach ($users as $user) {
                    $this->startTwoFactorClockFor($user, $account);
                }
            });
    }

    public function twoFactorIsOverdue(User $user, ?Account $account = null): bool
    {
        // No account at all means no customer rules, as before rules existed.
        $account ??= Tenant::current();

        if ($account === null || ! $this->requiresTwoFactorFor($user, $account)) {
            return false;
        }

        if ($user->hasTwoFactorEnabled()) {
            return false;
        }

        // The mailbox is always there: a rule that takes an email code as the
        // second factor is met at sign-in without anything to set up.
        if ($this->ruleFor($user, $account)->acceptsEmailCodeAsSecondFactor()) {
            return false;
        }

        return $this->twoFactorDeadlineFor($user, $account)->isPast();
    }

    // -----------------------------------------------------------------
    // Email domains
    // -----------------------------------------------------------------

    /**
     * @param  array<int, string>  $domains
     * @return array<int, string>
     */
    public function normalizeDomains(array $domains): array
    {
        $normalized = [];

        foreach ($domains as $domain) {
            $domain = mb_strtolower(trim((string) $domain));
            $domain = ltrim($domain, '@');

            // People paste an address when asked for a domain.
            if (str_contains($domain, '@')) {
                $domain = substr($domain, strrpos($domain, '@') + 1);
            }

            if ($domain !== '' && str_contains($domain, '.')) {
                $normalized[] = $domain;
            }
        }

        return array_values(array_unique($normalized));
    }

    public function allowsEmail(string $email, ?Account $account = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        $allowed = $this->for($account)->allowedEmailDomains;

        if ($allowed === []) {
            return true;
        }

        $at = strrpos($email, '@');

        if ($at === false) {
            return false;
        }

        return in_array(mb_strtolower(substr($email, $at + 1)), $allowed, true);
    }

    // -----------------------------------------------------------------
    // IP allowlist
    // -----------------------------------------------------------------

    public function allowsIp(string $ip, ?Account $account = null): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        $policy = $this->for($account);

        // An empty list never blocks. A list that is switched to `enforce`
        // while empty would otherwise lock out every member of the account,
        // including whoever is editing the rule.
        if ($policy->ipAllowlist === []) {
            return true;
        }

        return IpRange::matchesAny($ip, $policy->ipAllowlist);
    }

    public function enforcesIp(?Account $account = null): bool
    {
        return $this->enabled() && $this->for($account)->enforcesIp();
    }

    public function warnsOnIp(?Account $account = null): bool
    {
        return $this->enabled() && $this->for($account)->warnsOnIp();
    }

    // -----------------------------------------------------------------
    // Sessions
    // -----------------------------------------------------------------

    public function sessionTimeoutMinutes(?Account $account = null): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        return max(0, $this->for($account)->sessionTimeoutMinutes);
    }

    // -----------------------------------------------------------------
    // Writing
    // -----------------------------------------------------------------

    /**
     * Save a policy and record what changed.
     *
     * Auditing this is not decoration: "who turned off the IP allowlist and
     * when" is the first question after an incident, and the settings store
     * keeps no history of its own.
     *
     * @param  array<string, mixed>  $values
     */
    public function update(Account $account, array $values): SecurityPolicySettings
    {
        if (array_key_exists('rules', $values)) {
            $values['rules'] = $this->normalizeRules((array) $values['rules']);
        }

        $policy = $this->for($account);
        $before = $policy->toArray();

        try {
            $policy->fill($values)->save();
        } catch (Throwable $exception) {
            // The memoised instance now carries values that never reached the
            // store. Drop it rather than serve them for the rest of the request.
            $this->forget($account);

            throw $exception;
        }

        $this->resolved[(string) $account->getKey()] = $policy;

        if ($policy->requireTwoFactor && ! ($before['requireTwoFactor'] ?? false)) {
            $this->startTwoFactorClock($account);
        }

        if ($policy->rules !== ($before['rules'] ?? [])) {
            $this->startTwoFactorClockForCoveredUsers($account);
        }

        ActivityLogService::log(
            subject: $account,
            action: 'security.policy_changed',
            oldValues: $before,
            newValues: $policy->toArray(),
        );

        return $policy;
    }
}
