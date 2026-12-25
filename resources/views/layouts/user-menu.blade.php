{{--
    `x-data` with no value opens an Alpine tree: without it, the `x-on:click` of the
    appearance modes would not be processed if this partial were included outside
    the sidebar (which does bring its own `x-data`).
--}}
<flux:dropdown position="top" align="start" class="w-full" x-data>
    <flux:sidebar.profile
        :name="Auth::user()->name"
        :initials="Auth::user()->initials"
        :chevron="true"
    />

    <flux:menu>
        @if (Auth::user()->account)
            <flux:menu.heading>{{ Auth::user()->account->name }}</flux:menu.heading>
        @endif

        <flux:menu.item icon="user" :href="route('base-tenant.profile')" wire:navigate>
            {{ __('base-tenant::app.dropdown.link.profile') }}
        </flux:menu.item>

        {{-- The editor can be switched off (base-tenant.settings.enabled). --}}
        @if (Route::has('base-tenant.settings.index') && Gate::allows('accounts.update'))
            <flux:menu.item icon="cog-6-tooth" :href="route('base-tenant.settings.index')" wire:navigate>
                {{ __('base-tenant::app.dropdown.link.settings') }}
            </flux:menu.item>
        @endif

        <flux:menu.separator />

        {{--
            `$flux.appearance` is the reactive property Flux exposes as
            Alpine magic; it is backed by `localStorage['flux.appearance']` and
            accepts `light`, `dark` and `system`.
        --}}
        <flux:menu.submenu icon="swatch" :heading="__('base-tenant::app.appearance.label')">
            <flux:menu.item icon="sun" x-on:click="$flux.appearance = 'light'">
                {{ __('base-tenant::app.appearance.light') }}
            </flux:menu.item>

            <flux:menu.item icon="moon" x-on:click="$flux.appearance = 'dark'">
                {{ __('base-tenant::app.appearance.dark') }}
            </flux:menu.item>

            <flux:menu.item icon="computer-desktop" x-on:click="$flux.appearance = 'system'">
                {{ __('base-tenant::app.appearance.system') }}
            </flux:menu.item>
        </flux:menu.submenu>

        <flux:menu.separator />

        <livewire:base-tenant.logout />
    </flux:menu>
</flux:dropdown>
