{{--
    One figure on a dashboard: what it measures, the value, and an optional
    line of context below (a trend, a limit, a date).

    <x-base-tenant::stat :label="__('...')" :value="$count" icon="users" :hint="__('...')" />

    `tone` (success, warning, danger, info) colours the value to flag it: a
    negative balance, an alert count. Left null, the value stays neutral.

    <x-base-tenant::stat :label="__('...')" :value="$balance" :tone="$balance < 0 ? 'danger' : null" />
--}}
@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'href' => null,
    'tone' => null,
])

@php
    $valueClasses = match ($tone) {
        'success' => 'text-success-600 dark:text-success-400',
        'warning' => 'text-warning-600 dark:text-warning-400',
        'danger' => 'text-danger-600 dark:text-danger-400',
        'info' => 'text-info-600 dark:text-info-400',
        default => 'text-zinc-900 dark:text-white',
    };
@endphp

<{{ $href ? 'a' : 'div' }}
    @if($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->class(['block rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900', 'transition hover:border-zinc-300 dark:hover:border-zinc-700' => $href]) }}
    data-stat
>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums {{ $valueClasses }}">{{ $value }}</p>
        </div>

        @if($icon)
            <div class="rounded-lg bg-accent-50 p-2 text-accent-600 dark:bg-accent-900/40 dark:text-accent-400">
                <flux:icon :icon="$icon" class="size-5" />
            </div>
        @endif
    </div>

    @if($hint || isset($footer))
        <div class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">
            {{ $hint }}
            {{ $footer ?? '' }}
        </div>
    @endif
</{{ $href ? 'a' : 'div' }}>
