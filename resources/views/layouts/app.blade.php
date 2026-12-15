<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />

    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Applies the saved theme before the first paint: without this the page
         flashes light before switching to dark. --}}
    @fluxAppearance
</head>
<body class="min-h-screen font-sans antialiased bg-white text-zinc-900 dark:bg-zinc-900 dark:text-white">
    <flux:toast />

    {{-- `collapsible` with no value equals `collapsible="true"`: a drawer on mobile
         and collapsed to icons on desktop. Flux takes care of remembering the
         desktop state between visits. --}}
    <flux:sidebar sticky collapsible class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-950">
        <flux:sidebar.header>
            <flux:sidebar.brand :href="route('base-tenant.dashboard')" :name="config('app.name', 'Laravel')" wire:navigate>
                <x-slot name="logo" class="bg-accent-500 text-white">
                    <flux:icon.bolt variant="micro" />
                </x-slot>
            </flux:sidebar.brand>

            <flux:sidebar.collapse class="max-lg:hidden" />
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />
        </flux:sidebar.header>

        @include('base-tenant::layouts.navigation-items')

        <flux:sidebar.spacer />

        @include('base-tenant::layouts.user-menu')
    </flux:sidebar>

    <flux:header sticky class="border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" />

        {{-- The breadcrumbs come from the menu: an entry hidden by permission or
             by feature also disappears from here, without keeping a second
             list. They are hidden on mobile, where they do not fit and the
             screen title already says where you are. --}}
        @php($rastro = Base\Tenant\Facades\Menu::trail(Auth::user()))

        @if($rastro !== [])
            <flux:breadcrumbs class="max-sm:hidden">
                @foreach($rastro as $paso)
                    <flux:breadcrumbs.item :href="$paso['href']" wire:navigate>
                        {{ $paso['title'] }}
                    </flux:breadcrumbs.item>
                @endforeach
            </flux:breadcrumbs>
        @endif

        <flux:spacer />

        <div class="hidden sm:block">
            @livewire('base-tenant.account-switcher')
        </div>

        @livewire('base-tenant.notification-bell')
    </flux:header>

    <flux:main container>
        {{-- The banner lives inside `flux:main` on purpose: `flux.css` builds
             the shell grid on the direct children of `body` and only
             knows the `header`, `sidebar`, `main`, `footer` and `aside` areas.
             A loose child between the header and the content would place itself
             and break the grid. --}}
        @impersonating
            <flux:callout variant="warning" icon="exclamation-triangle" inline class="mb-6">
                <flux:callout.text>
                    {{ __('base-tenant::users.impersonation_banner', ['name' => Auth::user()->name]) }}
                </flux:callout.text>

                <x-slot name="actions">
                    <flux:button size="sm" :href="route('impersonate.leave')">
                        {{ __('base-tenant::users.leave_impersonation') }}
                    </flux:button>
                </x-slot>
            </flux:callout>
        @endImpersonating

        {{-- The package's redirects leave their notice in `status` or `error`.
             Without this block the person lands without knowing whether what
             they did worked. --}}
        @if(session('status'))
            <flux:callout variant="success" icon="check-circle" inline class="mb-6">
                <flux:callout.text>{{ session('status') }}</flux:callout.text>
            </flux:callout>
        @endif

        @if(session('error'))
            <flux:callout variant="danger" icon="exclamation-triangle" inline class="mb-6">
                <flux:callout.text>{{ session('error') }}</flux:callout.text>
            </flux:callout>
        @endif

        {{ $slot }}
    </flux:main>

    @livewireScripts
    @fluxScripts

    {{-- Components that ship their own JavaScript push it
         here. Without this stack, a `@push('scripts')` is lost
         silently and the component sits inert on the page. --}}
    @stack('scripts')
</body>
</html>
