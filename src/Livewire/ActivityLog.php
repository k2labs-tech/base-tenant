<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire;

use Base\Tenant\Livewire\Concerns\InteractsWithTable;
use Base\Tenant\Models\ActivityLog as ActivityLogModel;
use Base\Tenant\Models\User;
use Base\Tenant\Support\Search;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('base-tenant::layouts.app')]
class ActivityLog extends Component
{
    // Aliased because `resetFilters()` is extended here with four more filters, and
    // `parent::` would not work: a trait is flattened into the class.
    use InteractsWithTable {
        resetFilters as protected resetTableFilters;
    }

    #[Url(except: '')]
    public string $filterAction = '';

    #[Url(except: '')]
    public string $filterUser = '';

    /** `Y-m-d` dates, as an `input[type=date]` writes them. */
    #[Url(except: '')]
    public string $filterFrom = '';

    #[Url(except: '')]
    public string $filterUntil = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->hasPermission('activity.view'), 403);
    }

    /**
     * @return array<int, string>
     */
    protected function sortableColumns(): array
    {
        return ['created_at', 'action'];
    }

    public function hasActiveFilters(): bool
    {
        return $this->search !== ''
            || $this->filterAction !== ''
            || $this->filterUser !== ''
            || $this->filterFrom !== ''
            || $this->filterUntil !== '';
    }

    public function updatedFilterAction(): void
    {
        $this->resetPage();
    }

    public function updatedFilterUser(): void
    {
        $this->resetPage();
    }

    public function updatedFilterFrom(): void
    {
        $this->resetPage();
    }

    public function updatedFilterUntil(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['filterAction', 'filterUser', 'filterFrom', 'filterUntil']);

        $this->resetTableFilters();
    }

    public function render(): View
    {
        $activities = $this->activities();

        return view('base-tenant::livewire.activity-log', [
            'activities' => $activities,
            'isEmptyTable' => $this->isEmptyResult($activities),
            'hasActiveFilters' => $this->hasActiveFilters(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'actions' => $this->baseQuery()->distinct()->pluck('action'),
            'causers' => $this->causers(),
            'activeFilterCount' => $this->activeFilterCount(),
            // With no requested sort the default one applies, which here is
            // descending: the header has to draw that arrow and not the one for
            // `sortDirection`, which is still at its initial 'asc'.
            'effectiveDirection' => $this->sortBy === null ? 'desc' : $this->sortDirection,
            'density' => $this->resolvedDensity(),
            'rowPadding' => $this->densityClasses(),
            'summary' => $this->summary(),
        ]);
    }

    /**
     * The header count: how many entries the viewer can reach, without
     * filters. It repeats the scope of `baseQuery()` on purpose, because that one
     * carries the active filters and the count has to be the total.
     *
     * @return array<string, int>
     */
    protected function summary(): array
    {
        return [
            'total' => ActivityLogModel::query()
                ->when(Auth::user()->isSuperAdmin(), fn (Builder $query): Builder => $query->acrossAccounts())
                ->count(),
        ];
    }

    /** How many filters are set, for the dropdown's counter. */
    protected function activeFilterCount(): int
    {
        return count(array_filter([
            $this->filterAction,
            $this->filterUser,
            $this->filterFrom,
            $this->filterUntil,
        ], fn (string $filter): bool => $filter !== ''));
    }

    /**
     * An activity log reads from newest to oldest, so the default
     * sort is descending and not the trait's ascending one.
     */
    protected function activities(): LengthAwarePaginator
    {
        $query = $this->baseQuery()->with(['causer', 'subject']);

        return $this->applySort($query, 'created_at', 'desc')->paginate($this->resolvedPerPage());
    }

    /**
     * Who appears as authors, for the dropdown. It comes from the query
     * without the user filter: if it came from the visible page, filtering by
     * someone would leave them as the only option and there would be no way back.
     *
     * @return Collection<int, User>
     */
    protected function causers(): Collection
    {
        $ids = ActivityLogModel::query()
            ->when(Auth::user()->isSuperAdmin(), fn (Builder $query): Builder => $query->acrossAccounts())
            ->whereNotNull('causer_id')
            ->distinct()
            ->pluck('causer_id');

        return config('base-tenant.models.user', User::class)::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();
    }

    /**
     * The account scope is applied by the model's global scope; superadmins
     * opt out of it explicitly.
     */
    /**
     * The filters come from the request, and a date column compared with
     * something that is not a date errors in PostgreSQL instead of returning an empty list.
     */
    protected function esFecha(string $valor): bool
    {
        if ($valor === '') {
            return false;
        }

        try {
            Carbon::parse($valor);
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    protected function baseQuery(): Builder
    {
        return ActivityLogModel::query()
            ->when(Auth::user()->isSuperAdmin(), fn (Builder $query): Builder => $query->acrossAccounts())
            ->when($this->filterAction, fn (Builder $query): Builder => $query->where('action', $this->filterAction))
            // Only if the value can be a key: comparing a uuid column
            // with anything else is an error in PostgreSQL, not an empty
            // list, and the value comes from the request.
            ->when(
                Str::isUuid($this->filterUser),
                fn (Builder $query): Builder => $query->where('causer_id', $this->filterUser)
            )
            ->when(
                $this->esFecha($this->filterFrom),
                fn (Builder $query): Builder => $query->where('created_at', '>=', $this->filterFrom.' 00:00:00')
            )
            // Up to the end of the day: with `<= 'Y-m-d'` an entry from that afternoon
            // would be left out and it would look as if nothing happened that day.
            ->when(
                $this->esFecha($this->filterUntil),
                fn (Builder $query): Builder => $query->where('created_at', '<=', $this->filterUntil.' 23:59:59')
            )
            ->when($this->search, function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->where('description', Search::operator(), "%{$this->search}%")
                        ->orWhere('action', Search::operator(), "%{$this->search}%");
                });
            });
    }
}
