<?php

namespace Base\Tenant\Livewire;

use Base\Tenant\Services\NotificationService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The bell in the header: the unread count and the latest notifications of
 * the account in context, plus the ones about no account in particular.
 */
class NotificationBell extends Component
{
    // Both are rebuilt on the server from the user's own notifications; the
    // browser has no business rewriting them between requests.
    #[Locked]
    public $unreadCount = 0;

    #[Locked]
    public $recentNotifications = [];

    public $showDropdown = false;

    public function mount()
    {
        $this->refreshNotifications();
    }

    #[On('notificationRead')]
    public function refreshNotifications()
    {
        $user = auth()->user();

        $this->unreadCount = NotificationService::getUnreadCount($user);

        $this->recentNotifications = NotificationService::visibleTo($user)
            ->take(config('base-tenant.notifications.dropdown_limit', 10))
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? __('base-tenant::notifications.untitled'),
                    'message' => $notification->data['message'] ?? '',
                    'action_url' => $notification->data['action_url'] ?? '#',
                    'priority' => $notification->data['priority'] ?? 'low',
                    'icon' => $notification->data['icon'] ?? 'bell',
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at,
                    'time_ago' => $notification->created_at->diffForHumans(),
                ];
            })
            ->toArray();
    }

    public function markAsRead(string $notificationId)
    {
        NotificationService::markAsRead(auth()->user(), $notificationId);
        $this->refreshNotifications();
        $this->dispatch('notificationRead');
    }

    public function markAllAsRead()
    {
        NotificationService::markAllAsRead(auth()->user());
        $this->refreshNotifications();
        $this->dispatch('notificationRead');
    }

    public function toggleDropdown()
    {
        $this->showDropdown = ! $this->showDropdown;
    }

    public function render()
    {
        return view('base-tenant::livewire.notification-bell');
    }
}
