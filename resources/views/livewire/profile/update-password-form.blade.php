<form wire:submit="updatePassword">
    <x-base-tenant::form-section
        :heading="__('base-tenant::app.profile.update_password')"
        :description="__('base-tenant::app.profile.update_password_description')"
    >
        <flux:input
            wire:model="current_password"
            type="password"
            :label="__('base-tenant::app.profile.current_password')"
            autocomplete="current-password"
            viewable
        />

        <flux:input
            wire:model="password"
            type="password"
            :label="__('base-tenant::app.profile.new_password')"
            autocomplete="new-password"
            viewable
        />

        <flux:input
            wire:model="password_confirmation"
            type="password"
            :label="__('base-tenant::app.profile.confirm_password')"
            autocomplete="new-password"
            viewable
        />

        <flux:button type="submit" variant="primary">
            <span wire:loading.remove wire:target="updatePassword">{{ __('base-tenant::app.profile.save') }}</span>
            <span wire:loading wire:target="updatePassword">{{ __('base-tenant::common.saving') }}</span>
        </flux:button>
    </x-base-tenant::form-section>
</form>
