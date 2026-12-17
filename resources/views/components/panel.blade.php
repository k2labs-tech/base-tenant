{{--
    The surface every block of content sits on: tables, forms, lists, detail
    views. A table goes in edge to edge (`:padded="false"`); anything else gets
    the default padding.

    The toolbar is always search | filter | view, in that order, separated with
    <x-base-tenant::panel.divider />. The footer holds pagination or totals.

    <x-base-tenant::panel heading="..." description="..." :padded="false">
        <x-slot:toolbar>...</x-slot:toolbar>
        <x-slot:actions>...</x-slot:actions>
        ...
        <x-slot:footer>{{ $rows->links() }}</x-slot:footer>
    </x-base-tenant::panel>
--}}
@props([
    'heading' => null,
    'description' => null,
    'padded' => true,
])

<div {{ $attributes->class('overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900') }} data-panel>
    @if($heading || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
            <div class="min-w-0">
                @if($heading)
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $heading }}</h2>
                @endif

                @if($description)
                    <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    @isset($toolbar)
        <div class="flex flex-wrap items-center gap-2 border-b border-zinc-200 bg-zinc-50/60 px-3 py-2.5 dark:border-zinc-800 dark:bg-zinc-900/40">
            {{ $toolbar }}
        </div>
    @endisset

    <div @class(['p-4 sm:p-5' => $padded])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">
            {{ $footer }}
        </div>
    @endisset
</div>
