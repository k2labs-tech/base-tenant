{{--
    One block of a form screen: what the block is about on the left, its fields
    on the right. Blocks are separated with <flux:separator />.

    <x-base-tenant::form-section :heading="__('...')" :description="__('...')">
        <flux:input wire:model="name" :label="__('...')" />
    </x-base-tenant::form-section>
--}}
@props([
    'heading',
    'description' => null,
])

<section {{ $attributes->class('grid gap-6 md:grid-cols-3') }} data-form-section>
    <div class="md:col-span-1">
        <flux:heading size="lg">{{ $heading }}</flux:heading>

        @if($description)
            <flux:subheading>{{ $description }}</flux:subheading>
        @endif
    </div>

    <div class="max-w-xl space-y-4 md:col-span-2">
        {{ $slot }}
    </div>
</section>
