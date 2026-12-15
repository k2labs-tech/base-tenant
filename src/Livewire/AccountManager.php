<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire;

use Base\Tenant\Livewire\Concerns\InteractsWithTable;
use Base\Tenant\Models\Account;
use Base\Tenant\Services\AccountDeletionService;
use Base\Tenant\Support\Search;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('base-tenant::layouts.app')]
class AccountManager extends Component
{
    // Aliased because `resetFilters()` is extended here with the subscription, and
    // `parent::` would not work: a trait is flattened into the class.
    use InteractsWithTable {
        resetFilters as protected resetTableFilters;
    }

    public ?Account $deletingAccount = null;

    /** One of `active`, `trialing` or `none`; anything else does not filter. */
    #[Url(except: '')]
    public string $filterSubscription = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Account::class);
    }

    public function render(): View
    {
        $accounts = $this->accounts();

        return view('base-tenant::livewire.account-manager', [
            'accounts' => $accounts,
            'isEmptyTable' => $this->isEmptyResult($accounts),
            'isSystemAdmin' => Auth::user()->isSuperAdmin(),
            'hasActiveFilters' => $this->hasActiveFilters(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'density' => $this->resolvedDensity(),
            'rowPadding' => $this->densityClasses(),
            'summary' => $this->summary(),
        ]);
    }

    /**
     * The header figures. They are counted over the screen's scope, not
     * over the page: the viewer wants to know how many accounts they reach, not
     * how many they are looking at right now.
     *
     * @return array<string, int>
     */
    protected function summary(): array
    {
        $base = fn (): Builder => Account::query()->unless(
            Auth::user()->isSuperAdmin(),
            fn (Builder $query): Builder => $query->whereIn('id', Auth::user()->accounts()->pluck('accounts.id'))
        );

        return [
            'total' => $base()->count(),
            'inactive' => $base()->where('active', false)->count(),
        ];
    }

    public function confirmDelete(Account $account): void
    {
        $this->authorize('delete', $account);

        $this->deletingAccount = $account;
        $this->modal('delete-account-modal')->show();
    }

    public function deleteAccount(): void
    {
        $this->authorize('delete', $this->deletingAccount);

        if (AccountDeletionService::hasUsers($this->deletingAccount)) {
            $this->refuseDeletion(__('base-tenant::accounts.cannot_delete_with_users'));

            return;
        }

        $blocking = AccountDeletionService::blockingTables($this->deletingAccount);

        if ($blocking !== []) {
            $this->refuseDeletion(__('base-tenant::accounts.cannot_delete_with_relations', [
                'tables' => implode(', ', $blocking),
            ]));

            return;
        }

        $this->deletingAccount->delete();

        $this->modal('delete-account-modal')->close();
        $this->deletingAccount = null;

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::accounts.account_removed'),
            text: __('base-tenant::accounts.removed_successfully'),
        );
    }

    /**
     * @return array<int, string>
     */
    protected function sortableColumns(): array
    {
        // `users_count` is allowed because the `withCount('users')` was already in
        // the query before it was touched: sorting by it adds no subquery
        // that was not already being paid for.
        return ['name', 'email', 'created_at', 'users_count'];
    }

    public function hasActiveFilters(): bool
    {
        return $this->search !== '' || $this->filterSubscription !== '';
    }

    public function updatedFilterSubscription(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('filterSubscription');

        $this->resetTableFilters();
    }

    protected function accounts(): LengthAwarePaginator
    {
        $user = Auth::user();

        $query = Account::query()
            ->unless($user->isSuperAdmin(), function (Builder $query) use ($user): void {
                $query->whereIn('id', $user->accounts()->pluck('accounts.id'));
            })
            ->withCount('users')
            // `owner` is eager loaded because it is now a column: without this the
            // table fires one query per row to render the same data.
            ->with(['subscriptions', 'owner'])
            ->when($this->search, function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('name', Search::operator(), "%{$this->search}%")
                        ->orWhere('email', Search::operator(), "%{$this->search}%");
                });
            });

        $this->applySubscriptionFilter($query);

        return $this->applySort($query, 'name')->paginate($this->resolvedPerPage());
    }

    /**
     * Order matters: Cashier's `active()` scope also picks up trialing
     * subscriptions, so "active" has to exclude them by hand or both
     * options would return the same thing and the filter would separate nothing.
     */
    protected function applySubscriptionFilter(Builder $query): void
    {
        $enPrueba = fn (Builder $query) => $query->onTrial();

        match ($this->filterSubscription) {
            'trialing' => $query->whereHas('subscriptions', $enPrueba),
            'active' => $query->whereHas('subscriptions', fn (Builder $query) => $query->active())
                ->whereDoesntHave('subscriptions', $enPrueba),
            'none' => $query->whereDoesntHave('subscriptions', fn (Builder $query) => $query->active()),
            default => null,
        };
    }

    protected function refuseDeletion(string $reason): void
    {
        Flux::toast(
            variant: 'danger',
            heading: __('base-tenant::accounts.error_deleting_account'),
            text: $reason,
        );

        $this->modal('delete-account-modal')->close();
    }
}
