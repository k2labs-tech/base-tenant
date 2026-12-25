@php
    use Base\Tenant\Facades\Menu;
    use Base\Tenant\Menu\SidebarGroups;

    // One icon per section of `base-tenant.menu.default_menus`. It is not decoration:
    // `flux:sidebar.group` only renders the flyout dropdown (the only thing visible
    // with the sidebar collapsed) when the group has an icon. A section without an icon
    // disappears completely when collapsed, so there is always a fallback one.
    // `base-tenant.menu.section_icons` lets the application choose its own icons and
    // override these built-in ones.
    $sectionIcons = array_merge([
        // Grid of panels: the workspace, where the day-to-day lives.
        'main' => 'squares-2x2',
        // The same cog the user menu uses for settings.
        'settings' => 'cog-6-tooth',
    ], (array) config('base-tenant.menu.section_icons', []));

    $sections = collect(config('base-tenant.menu.default_menus', ['main', 'settings']))
        ->map(fn (string $key): array => [
            'key' => $key,
            'icon' => $sectionIcons[$key] ?? 'folder',
            'items' => Menu::tree($key),
        ])
        ->filter(fn (array $section): bool => $section['items']->isNotEmpty());

    // Inherited by every navigation-item `@include`, nested groups included.
    $sidebarGroups = new SidebarGroups;
@endphp

<flux:sidebar.nav>
    @foreach($sections as $section)
        <flux:sidebar.group
            expandable
            :icon="$section['icon']"
            :heading="__('base-tenant::menus.names.'.$section['key'])"
            :expanded="$sidebarGroups->expanded('menu:'.$section['key'], true)"
            data-sidebar-group="menu:{{ $section['key'] }}"
        >
            @foreach($section['items'] as $item)
                @include('base-tenant::layouts.navigation-item', ['item' => $item])
            @endforeach
        </flux:sidebar.group>
    @endforeach
</flux:sidebar.nav>

{{-- Stores every group that is expanded or collapsed so the server renders it
     the same way on the next navigation (see SidebarGroups). `ui-disclosure`
     announces changes with `lofi-disclosable-change` and exposes its state in
     `value`. --}}
<script data-navigate-once>
    document.addEventListener('lofi-disclosable-change', (event) => {
        const group = event.target.closest?.('[data-sidebar-group]');

        if (! group || group !== event.target) {
            return;
        }

        const cookie = @js(\Base\Tenant\Menu\SidebarGroups::COOKIE);
        let stored = {};

        try {
            const current = document.cookie.split('; ').find((pair) => pair.startsWith(cookie + '='));
            stored = current ? JSON.parse(decodeURIComponent(current.slice(cookie.length + 1))) : {};
        } catch {
            stored = {};
        }

        stored[group.dataset.sidebarGroup] = Boolean(group.value);

        document.cookie = `${cookie}=${encodeURIComponent(JSON.stringify(stored))}; path=/; max-age=31536000; SameSite=Lax`;
    });
</script>

{{-- A counter that goes down without reloading: any component can dispatch
     `menu-badges-refresh` (e.g. `$this->dispatch('menu-badges-refresh')`
     after completing a task) and the sidebar fetches the numbers again. It only
     updates the counters already shown; one that appears from zero arrives with
     the next navigation. --}}
<script data-navigate-once>
    window.addEventListener('menu-badges-refresh', () => {
        clearTimeout(window.__baseTenantMenuBadges);
        window.__baseTenantMenuBadges = setTimeout(async () => {
            const response = await fetch(@js(route('base-tenant.menu.badges')), { headers: { Accept: 'application/json' } });

            if (! response.ok) {
                return;
            }

            const badges = await response.json();

            document.querySelectorAll('[data-menu-badge]').forEach((badge) => {
                const value = badges[badge.dataset.menuBadge];

                if (value === undefined) {
                    return;
                }

                badge.textContent = value ?? '';
                badge.hidden = value === null;
            });
        }, 300);
    });
</script>
