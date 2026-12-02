<x-base-tenant::app-layout>
    <div class="space-y-10">
        <div>
            <flux:heading size="xl">{{ __('base-tenant::app.profile.title') }}</flux:heading>
            <flux:subheading>{{ __('base-tenant::app.profile.subtitle') }}</flux:subheading>
        </div>

        <flux:separator />

        <livewire:base-tenant.profile.update-profile-information-form />

        <flux:separator />

        <livewire:base-tenant.preferences />

        <flux:separator />

        <livewire:base-tenant.profile.update-password-form />

        <flux:separator />

        <livewire:base-tenant.profile.connected-accounts />

        <flux:separator />

        {{-- Blocks owned by a module refuse to mount while it is off. --}}
        @if (\Base\Tenant\Support\Module::enabled(\Base\Tenant\Support\Module::PASSWORDLESS))
            <livewire:base-tenant.profile.passkeys />

            <flux:separator />
        @endif

        <livewire:base-tenant.two-factor-authentication />

        <flux:separator />

        @if (\Base\Tenant\Support\Module::enabled(\Base\Tenant\Support\Module::SECURITY))
            <livewire:base-tenant.profile.active-sessions />

            <flux:separator />
        @endif

        <livewire:base-tenant.profile.delete-user-form />
    </div>
</x-base-tenant::app-layout>
