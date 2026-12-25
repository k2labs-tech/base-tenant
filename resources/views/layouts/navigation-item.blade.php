@if(empty($item['children']))
    <flux:sidebar.item
        :href="$item['href'] ?? '#'"
        :icon="$item['icon']"
        :current="$item['active']"
        :badge="$item['badge']"
        badge:data-menu-badge="{{ $item['key'] ?? '' }}"
        :target="$item['target']"
        wire:navigate
    >{{ $item['title'] }}</flux:sidebar.item>
@else
    {{-- An entry with children and no icon of its own would turn invisible when
         the sidebar collapses: `flux:sidebar.group` hides the dropdown and puts
         nothing in its place. `folder` is the neutral stand-in for that case. --}}
    <flux:sidebar.group
        expandable
        :icon="$item['icon'] ?? 'folder'"
        :heading="$item['title']"
        :expanded="($sidebarGroups ?? new \Base\Tenant\Menu\SidebarGroups)->expanded('item:'.($item['key'] ?? $item['title']), $item['active'])"
        data-sidebar-group="item:{{ $item['key'] ?? $item['title'] }}"
    >
        @foreach($item['children'] as $hijo)
            @include('base-tenant::layouts.navigation-item', ['item' => $hijo])
        @endforeach
    </flux:sidebar.group>
@endif
