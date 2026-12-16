<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Shared state for the table screens: search, sort and page size, all in
 * the URL so it survives a refresh and can be shared
 * by link.
 *
 * It does not touch the query: each component still owns its own and decides
 * which columns it allows sorting by.
 */
trait InteractsWithTable
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: null)]
    public ?string $sortBy = null;

    #[Url(except: 'asc')]
    public string $sortDirection = 'asc';

    #[Url(except: 25)]
    public int $perPage = 25;

    /**
     * Columns this component allows sorting by.
     *
     * It is an agreement, not a barrier: nothing stops a component from reading
     * `$sortBy` on its own instead of going through `applySort()`, and in fact
     * the view reads it to know which header gets the arrow. The real guarantee
     * lives in each screen's tests, which check that the query ignores an
     * undeclared column; without that test, nothing here enforces it.
     *
     * @return array<int, string>
     */
    abstract protected function sortableColumns(): array;

    public function sort(string $column): void
    {
        if (! in_array($column, $this->sortableColumns(), true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';

            return;
        }

        $this->sortBy = $column;
        $this->sortDirection = 'asc';
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'sortBy', 'sortDirection']);
        $this->resetPage();
    }

    /** Any change of criteria invalidates the page you were on. */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    /**
     * Applies the requested sort, if it is one of the declared ones, and lets
     * the component apply its own default when there is none.
     *
     * `$defaultDirection` has a default value so existing calls stay
     * untouched: only callers that need something else pass it, such as the
     * activity log, which reads from newest to oldest.
     *
     * This is the only door through which `sortBy` reaches the query: the value
     * can come in through the URL without going through `sort()`, so the
     * whitelist is checked again here and not at the entry point.
     *
     * This is not about SQL injection: `orderBy()` quotes the identifier,
     * so a value with syntax inside is not executed, it becomes a
     * nonsensical column name. What the whitelist prevents is sorting by
     * columns nobody meant to expose (`?sortBy=password` leaks the relative
     * order of the hashes) and a 500 error on the production engine, which
     * SQLite does not reproduce: it accepts the unknown identifier as a literal.
     */
    protected function applySort(Builder $query, string $default, string $defaultDirection = 'asc'): Builder
    {
        if ($this->sortBy === null || ! in_array($this->sortBy, $this->sortableColumns(), true)) {
            return $query->orderBy($default, $defaultDirection === 'desc' ? 'desc' : 'asc');
        }

        return $query->orderBy($this->sortBy, $this->sortDirection === 'desc' ? 'desc' : 'asc');
    }

    /**
     * The in-memory version of `applySort()`, for screens whose listing
     * does not come from a query. Same whitelist, for the same reason:
     * `sortBy` still comes from the URL, whoever renders it.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return Collection<int, array<string, mixed>>
     */
    protected function applySortToCollection(Collection $items, string $default, string $defaultDirection = 'asc'): Collection
    {
        $requested = $this->sortBy !== null && in_array($this->sortBy, $this->sortableColumns(), true);

        $column = $requested ? $this->sortBy : $default;
        $direction = $requested ? $this->sortDirection : $defaultDirection;

        $sorted = $items->sortBy($column);

        return $direction === 'desc'
            ? $sorted->reverse()->values()
            : $sorted->values();
    }

    /**
     * Whether the table is truly empty, and not just that you went past the last page.
     *
     * `isEmpty()` does not tell the two apart: with `?page=5` over a single row
     * the collection comes back empty and the screen announced "nothing yet" on
     * top of data that does exist. It is reachable by URL, which is exactly
     * what these screens share by link.
     */
    protected function isEmptyResult(LengthAwarePaginator $result): bool
    {
        return $result->total() === 0;
    }

    /** Sizes the selector offers, and the only ones accepted. */
    public const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /**
     * The page size also comes from the user. Only the list the selector
     * offers is accepted, not a range: with a range, `?perPage=97` would pass
     * and the accepted values would stop matching the offered ones.
     */
    protected function resolvedPerPage(): int
    {
        if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            return 25;
        }

        return $this->perPage;
    }

    /** Densities the switcher offers, and the only ones accepted. */
    public const DENSITIES = ['comfortable', 'compact'];

    /**
     * How many rows fit on screen is a usage preference, not a style one:
     * whoever reviews a long list every day wants it compact. It goes in the
     * URL like the rest of the table state, so it also comes from the user
     * and is validated the same way.
     */
    #[Url(except: 'comfortable')]
    public string $density = 'comfortable';

    protected function resolvedDensity(): string
    {
        return in_array($this->density, self::DENSITIES, true) ? $this->density : 'comfortable';
    }

    /** Row height and cell padding, ready for the view. */
    protected function densityClasses(): string
    {
        return $this->resolvedDensity() === 'compact'
            ? 'py-1.5 text-sm'
            : 'py-3';
    }
}
