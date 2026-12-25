<?php

namespace Base\Tenant\Livewire\Notifications;

use Base\Tenant\Services\NotificationService;
use Base\Tenant\Support\JsonText;
use Base\Tenant\Support\Search;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $filterPriority = 'all';

    public $filterReadStatus = 'all'; // all, read, unread

    public $search = '';

    public $selectedNotifications = [];

    public bool $showDeleteModal = false;

    protected $queryString = [
        'filterPriority' => ['except' => 'all'],
        'filterReadStatus' => ['except' => 'all'],
        'search' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterPriority()
    {
        $this->resetPage();
    }

    public function updatingFilterReadStatus()
    {
        $this->resetPage();
    }

    /**
     * All three filters go back to their initial value at once.
     *
     * The page too: staying on the fourth one after clearing the filters leaves
     * an empty list on top of data that does exist.
     */
    public function resetFilters(): void
    {
        $this->reset(['search', 'filterPriority', 'filterReadStatus']);
        $this->resetPage();
    }

    public function markAsRead(string $notificationId)
    {
        NotificationService::markAsRead(auth()->user(), $notificationId);
        $this->dispatch('notificationRead');
    }

    public function markAllAsRead()
    {
        NotificationService::markAllAsRead(auth()->user());
        $this->selectedNotifications = [];
        $this->dispatch('notificationRead');
    }

    public function markSelectedAsRead()
    {
        foreach ($this->selectedNotifications as $notificationId) {
            NotificationService::markAsRead(auth()->user(), $notificationId);
        }

        $this->selectedNotifications = [];
        $this->dispatch('notificationRead');
    }

    public function confirmDeleteSelected()
    {
        $this->showDeleteModal = true;
    }

    public function deleteSelected()
    {
        $this->showDeleteModal = false;

        // The selection comes from the browser: only what the user can see
        // here is deleted, whatever ids it holds.
        NotificationService::visibleTo(auth()->user())
            ->whereIn('id', $this->selectedNotifications)
            ->delete();

        $this->selectedNotifications = [];
    }

    public function render()
    {
        $query = NotificationService::visibleTo(auth()->user());

        // Apply priority filter
        if ($this->filterPriority !== 'all') {
            $query->where(JsonText::key('data', 'priority'), $this->filterPriority);
        }

        // Apply read status filter
        if ($this->filterReadStatus === 'read') {
            $query->whereNotNull('read_at');
        } elseif ($this->filterReadStatus === 'unread') {
            $query->whereNull('read_at');
        }

        // Apply search
        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->where(JsonText::key('data', 'title'), Search::operator(), "%{$this->search}%")
                    ->orWhere(JsonText::key('data', 'message'), Search::operator(), "%{$this->search}%");
            });
        }

        $notifications = $query->paginate(config('base-tenant.notifications.per_page', 25));

        return view('base-tenant::livewire.notifications.index', [
            'notifications' => $notifications,
            // The header count covers the whole inbox, not the page
            // nor what the filters let through.
            'unreadCount' => NotificationService::getUnreadCount(auth()->user()),
            'hasActiveFilters' => $this->search !== ''
                || $this->filterPriority !== 'all'
                || $this->filterReadStatus !== 'all',
        ])->layout('base-tenant::layouts.app');
    }
}
