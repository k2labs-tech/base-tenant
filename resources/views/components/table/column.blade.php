{{--
    A table header cell. Pass `sortable` with the column's sort key to make it
    a button that calls the component's sort action; `sorted` and `direction`
    say which column is sorted now and which way.

    <x-base-tenant::table.column sortable="name" :sorted="$sortBy" :direction="$sortDirection">
        {{ __('Name') }}
    </x-base-tenant::table.column>

    The action defaults to `sort` (InteractsWithTable); pass `action="sortBy"`
    for a component that names it differently.
--}}
@props([
    'sortable' => null,
    'sorted' => null,
    'direction' => 'asc',
    'action' => 'sort',
])

@php
    $isSorted = $sortable !== null && $sorted === $sortable;
@endphp

<th scope="col" {{ $attributes->class('px-4 py-2.5 text-left text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400') }}
    @if($isSorted) aria-sort="{{ $direction === 'desc' ? 'descending' : 'ascending' }}" @endif
>
    @if($sortable !== null)
        <button type="button" wire:click="{{ $action }}('{{ $sortable }}')" class="group inline-flex items-center gap-1 uppercase tracking-wider transition-colors hover:text-zinc-900 dark:hover:text-white">
            {{ $slot }}
            <flux:icon
                :icon="$isSorted && $direction === 'desc' ? 'chevron-down' : 'chevron-up'"
                variant="micro"
                @class(['transition-opacity', 'opacity-0 group-hover:opacity-60' => ! $isSorted])
            />
        </button>
    @else
        {{ $slot }}
    @endif
</th>
