{{--
    What a screen shows when there is nothing in it yet: what would be here and
    the action that puts it there. Never just a centred sentence.

    <x-base-tenant::empty-state icon="folder" :heading="__('...')" :description="__('...')">
        <x-slot:actions><flux:button variant="primary">...</flux:button></x-slot:actions>
    </x-base-tenant::empty-state>
--}}
@props([
    'heading',
    'description' => null,
    'icon' => null,
])

<div {{ $attributes->class('flex flex-col items-center rounded-lg border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-600') }} data-empty-state>
    @if($icon)
        <div class="mb-3 rounded-lg bg-zinc-100 p-2.5 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
            <flux:icon :icon="$icon" class="size-5" />
        </div>
    @endif

    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $heading }}</p>

    @if($description)
        <p class="mt-1 max-w-md text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
    @endif

    {{ $slot }}

    @isset($actions)
        <div class="mt-4 flex flex-wrap justify-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
