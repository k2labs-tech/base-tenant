<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire;

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Livewire\Concerns\InteractsWithTable;
use Base\Tenant\Models\Role;
use Base\Tenant\Models\User;
use Base\Tenant\Support\Home;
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
class UserManager extends Component
{
    // The trait is aliased because `resetFilters()` is extended here with
    // the role, and `parent::` would not work: a trait is flattened into the class.
    use InteractsWithTable {
        resetFilters as protected resetTableFilters;
    }

    public ?User $deletingUser = null;

    /**
     * Unlike `sortBy`, the role has no whitelist, and that is on purpose:
     * it goes as a bound value into a `where`, so there is no injection, and
     * filtering by a role that does not exist returns nobody. The only thing it
     * leaks is that the role name exists, and the names are already visible in
     * the user editor. Before "fixing" it, note that this was looked into.
     */
    #[Url(except: '')]
    public string $filterRole = '';

    public function mount(): void
    {
        $this->authorize('viewAny', $this->userModel());
    }

    public function render(): View
    {
        $users = $this->users();

        return view('base-tenant::livewire.user-manager', [
            'users' => $users,
            'isEmptyTable' => $this->isEmptyResult($users),
            'roles' => Role::query()->assignable()->orderBy('display_name')->get(),
            'isSystemAdmin' => Auth::user()->isSuperAdmin(),
            'canEdit' => Auth::user()->can('create', $this->userModel()),
            'hasActiveFilters' => $this->hasActiveFilters(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'density' => $this->resolvedDensity(),
            'rowPadding' => $this->densityClasses(),
            'summary' => $this->summary(),
        ]);
    }

    /**
     * The model the application has configured, not the package's.
     *
     * Polymorphic relations store the class name: a user's roles are written
     * with the `model_type` of the configured model, so querying the
     * package's class yields a different morph and the relation does not
     * match. Policies are registered against the same configured class, so
     * authorizing against another one does not find its policy either.
     *
     * @return class-string<User>
     */
    protected function userModel(): string
    {
        return config('base-tenant.models.user', User::class);
    }

    /**
     * The figures in the context strip. They are computed over the screen's
     * scope, not over the page: the viewer wants to know how many there are,
     * not how many they are looking at right now.
     *
     * @return array<string, int>
     */
    protected function summary(): array
    {
        $base = fn () => $this->userModel()::query()->unless(
            Auth::user()->isSuperAdmin(),
            fn (Builder $query): Builder => $query->inAccount(Tenant::current())
        );

        return [
            'total' => $base()->count(),
            'unverified' => $base()->whereNull('email_verified_at')->count(),
        ];
    }

    /** Decides which of the two empty states is shown and whether clearing is offered. */
    public function hasActiveFilters(): bool
    {
        return $this->search !== '' || $this->filterRole !== '';
    }

    public function updatedFilterRole(): void
    {
        $this->resetPage();
    }

    /** The role is one more filter: the trait's `resetFilters()` does not know about it. */
    public function resetFilters(): void
    {
        $this->reset('filterRole');

        $this->resetTableFilters();
    }

    public function confirmDelete(User $user): void
    {
        $this->authorize('delete', $user);

        $this->deletingUser = $user;
        $this->modal('delete-user-modal')->show();
    }

    public function deleteUser(): void
    {
        $this->authorize('delete', $this->deletingUser);

        $this->deletingUser->delete();

        $this->modal('delete-user-modal')->close();
        $this->deletingUser = null;

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::users.user_removed'),
            text: __('base-tenant::users.removed_successfully'),
        );
    }

    public function impersonate(string $userId): mixed
    {
        $target = User::findOrFail($userId);

        $this->authorize('impersonate', $target);

        Auth::user()->impersonate($target);

        Flux::toast(
            variant: 'success',
            heading: __('base-tenant::users.impersonating'),
            text: __('base-tenant::users.impersonating_as', ['name' => $target->name]),
        );

        return redirect()->to(Home::url());
    }

    /**
     * @return array<int, string>
     */
    protected function sortableColumns(): array
    {
        return ['name', 'email', 'created_at'];
    }

    protected function users(): LengthAwarePaginator
    {
        $user = Auth::user();

        $query = $this->userModel()::query()
            ->unless(
                $user->isSuperAdmin(),
                fn (Builder $query): Builder => $query->inAccount(Tenant::current())
            )
            ->with(['roles', 'account'])
            ->when($this->search, function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('name', Search::operator(), "%{$this->search}%")
                        ->orWhere('email', Search::operator(), "%{$this->search}%");
                });
            })
            ->when($this->filterRole !== '', function (Builder $query): void {
                $query->whereHas('roles', function (Builder $query): void {
                    $query->where('name', $this->filterRole);
                });
            });

        return $this->applySort($query, 'name')->paginate($this->resolvedPerPage());
    }
}
