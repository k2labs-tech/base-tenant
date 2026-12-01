{{--
    The top of every screen: title, optional count, optional description and
    the screen's actions on the right. One component so a package screen and a
    host application screen open the same way.

    <x-base-tenant::page.header :title="__('...')" :count="$total" :description="__('...')">
        <x-slot:actions>
            <flux:button variant="primary" icon="plus">...</flux:button>
        </x-slot:actions>
    </x-base-tenant::page.header>
--}}
@props([
    'title',
    'count' => null,
    'description' => null,
])

<div {{ $attributes->class('flex flex-wrap items-start justify-between gap-4') }} data-page-header>
    <div class="min-w-0 space-y-1">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-white">{{ $title }}</h1>

            @if($count !== null)
                <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium tabular-nums text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    {{ is_numeric($count) ? number_format((float) $count) : $count }}
                </span>
            @endif

            {{ $badges ?? '' }}
        </div>

        @if($description)
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
