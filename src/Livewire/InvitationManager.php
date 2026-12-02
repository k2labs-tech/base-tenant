<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire;

use Base\Tenant\Exceptions\DomainNotAllowedException;
use Base\Tenant\Facades\Tenant;
use Base\Tenant\Livewire\Concerns\InteractsWithTable;
use Base\Tenant\Models\Role;
use Base\Tenant\Models\User;
use Base\Tenant\Models\UserInvite;
use Base\Tenant\Services\InvitationService;
use Base\Tenant\Support\Search;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('base-tenant::layouts.app')]
class InvitationManager extends Component
{
    // Alias porque `resetFilters()` se amplía aquí con el estado, y `parent::`
    // no serviría: un trait se aplana dentro de la clase.
    use InteractsWithTable {
        resetFilters as protected resetTableFilters;
    }

    /** Uno de `pending`, `expired` o `accepted`; otra cosa no filtra. */
    #[Url(except: '')]
    public string $filterStatus = '';

    /**
     * How many addresses one submission may invite. Every address is one
     * email, so the limit keeps a pasted list from turning into a mailing.
     */
    public const MAX_EMAILS_PER_BATCH = 50;

    /** One or more addresses, separated by commas, semicolons or new lines. */
    public string $emails = '';

    public string $selectedRole = '';

    public function mount(): void
    {
        $this->authorize('viewAny', UserInvite::class);
    }

    public function sendInvite(): void
    {
        $this->authorize('create', UserInvite::class);

        $this->validate([
            'emails' => ['required', 'string'],
            'selectedRole' => ['required', 'exists:roles,id'],
        ]);

        $account = Tenant::current();

        if (! $account) {
            $this->addError('emails', __('base-tenant::invitations.no_account'));

            return;
        }

        $addresses = $this->parsedEmails();

        if (count($addresses) > self::MAX_EMAILS_PER_BATCH) {
            $this->addError('emails', __('base-tenant::invitations.too_many_emails', ['max' => self::MAX_EMAILS_PER_BATCH]));

            return;
        }

        $members = User::query()
            ->whereIn('email', $addresses)
            ->inAccount($account)
            ->pluck('email')
            ->map(fn (string $email): string => mb_strtolower($email))
            ->all();

        $sent = [];
        $invalid = [];
        $alreadyMembers = [];
        $notAllowed = [];
        $notAllowedReason = null;

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $invalid[] = $address;

                continue;
            }

            if (in_array($address, $members, true)) {
                $alreadyMembers[] = $address;

                continue;
            }

            try {
                InvitationService::send($address, $account->getKey(), $this->selectedRole, auth()->user());
            } catch (DomainNotAllowedException $exception) {
                // The account restricts which domains may be invited. Saying
                // which ones is the difference between a refusal and a dead end.
                $notAllowed[] = $address;
                $notAllowedReason = $exception->getMessage();

                continue;
            }

            $sent[] = $address;
        }

        $leftOut = [...$alreadyMembers, ...$notAllowed, ...$invalid];

        if ($leftOut !== []) {
            $this->addError('emails', $this->leftOutMessage($alreadyMembers, $notAllowed, $notAllowedReason, $invalid));
        }

        if ($sent === []) {
            return;
        }

        // Only what still needs attention stays in the box, so it can be
        // fixed and sent again. The role is kept with it.
        $this->emails = implode("\n", $leftOut);

        if ($leftOut === []) {
            $this->reset('selectedRole');
        }

        Flux::toast(
            variant: 'success',
            heading: trans_choice('base-tenant::invitations.bulk_sent_title', count($sent), ['count' => count($sent)]),
            text: __('base-tenant::invitations.bulk_summary', [
                'sent' => count($sent),
                'skipped' => count($alreadyMembers) + count($notAllowed),
                'invalid' => count($invalid),
            ]),
        );
    }

    /**
     * The addresses typed or pasted in the box, lower-cased and without
     * repeats, in the order they were given.
     *
     * @return list<string>
     */
    protected function parsedEmails(): array
    {
        $parts = preg_split('/[\s,;]+/', $this->emails, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_map(mb_strtolower(...), $parts)));
    }

    /**
     * One line per reason an address was not invited, naming the addresses.
     *
     * @param  list<string>  $alreadyMembers
     * @param  list<string>  $notAllowed
     * @param  list<string>  $invalid
     */
    protected function leftOutMessage(array $alreadyMembers, array $notAllowed, ?string $notAllowedReason, array $invalid): string
    {
        $lines = [];

        if ($alreadyMembers !== []) {
            $lines[] = __('base-tenant::invitations.left_out_members', ['emails' => implode(', ', $alreadyMembers)]);
        }

        if ($notAllowed !== []) {
            $lines[] = __('base-tenant::invitations.left_out_not_allowed', ['emails' => implode(', ', $notAllowed)]).' '.$notAllowedReason;
        }

        if ($invalid !== []) {
            $lines[] = __('base-tenant::invitations.left_out_invalid', ['emails' => implode(', ', $invalid)]);
        }

        return implode(' ', $lines);
    }

    public function resendInvite(string $inviteId): void
    {
        $invite = UserInvite::findOrFail($inviteId);

        $this->authorize('resend', $invite);

        try {
            InvitationService::resend($invite);
        } catch (DomainNotAllowedException $exception) {
            // The rule was tightened after the invitation went out. Saying so
            // beats a generic error, and the invite is deliberately left alone.
            Flux::toast(variant: 'danger', text: $exception->getMessage());

            return;
        }

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::invitations.resent_title'),
            text: __('base-tenant::invitations.resent_text'),
        );
    }

    public function revokeInvite(string $inviteId): void
    {
        $invite = UserInvite::findOrFail($inviteId);

        $this->authorize('delete', $invite);

        InvitationService::revoke($invite);

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::invitations.revoked_title'),
            text: __('base-tenant::invitations.revoked_text'),
        );
    }

    public function render(): View
    {
        $invites = $this->invites();

        return view('base-tenant::livewire.invitation-manager', [
            'invites' => $invites,
            'isEmptyTable' => $this->isEmptyResult($invites),
            'hasActiveFilters' => $this->hasActiveFilters(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'roles' => Role::query()->assignable()->nonSystem()->orderBy('display_name')->get(),
            'density' => $this->resolvedDensity(),
            'rowPadding' => $this->densityClasses(),
            'summary' => $this->summary(),
        ]);
    }

    /**
     * Las cifras de la cabecera, contadas sobre el alcance de la pantalla y no
     * sobre la página. El alcance de cuenta lo pone el scope global del modelo,
     * igual que en el listado.
     *
     * @return array<string, int>
     */
    protected function summary(): array
    {
        return [
            'total' => UserInvite::query()->count(),
            'expired' => UserInvite::query()->expired()->count(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function sortableColumns(): array
    {
        return ['email', 'expires_at', 'created_at'];
    }

    public function hasActiveFilters(): bool
    {
        return $this->search !== '' || $this->filterStatus !== '';
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('filterStatus');

        $this->resetTableFilters();
    }

    /**
     * Antes solo se listaban las pendientes. Ahora entran las tres, porque un
     * filtro de estado cuyo listado base ya excluye dos de sus tres opciones no
     * filtra nada, y el estado escondido no se vería en la URL.
     */
    protected function invites(): LengthAwarePaginator
    {
        $query = UserInvite::query()
            ->with(['role', 'invitedBy'])
            ->when($this->search, function (Builder $query): void {
                $query->where('email', Search::operator(), "%{$this->search}%");
            });

        match ($this->filterStatus) {
            'pending' => $query->pending(),
            'expired' => $query->expired(),
            'accepted' => $query->accepted(),
            default => null,
        };

        return $this->applySort($query, 'created_at')->paginate($this->resolvedPerPage());
    }
}
