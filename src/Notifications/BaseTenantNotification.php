<?php

namespace Base\Tenant\Notifications;

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

abstract class BaseTenantNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected string $title;

    protected string $message;

    protected string $actionUrl;

    protected string $actionText = 'View';

    protected string $icon = 'bell';

    protected string $priority = 'low'; // low, medium, high

    protected string $category;

    protected array $causer;

    protected array $project;

    protected array $details = [];

    /**
     * The account the notification is about, so the bell shows it only in
     * that account. Left null, it is the account in context when the
     * notification is stored, which the queue carries over from the request
     * that sent it. Set it when sending about an account other than the one
     * in context.
     */
    protected ?string $accountId = null;

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'action_text' => $this->actionText,
            'icon' => $this->icon,
            'priority' => $this->priority,
            'category' => $this->category,
            'causer' => $this->causer,
            'project' => $this->project,
            'details' => $this->details,
            NotificationService::ACCOUNT_KEY => $this->accountId ?? Tenant::currentId(),
        ];
    }

    /**
     * Get notification priority color class
     */
    public function getPriorityColorClass(): string
    {
        return match ($this->priority) {
            'high' => 'bg-danger-500',
            'medium' => 'bg-warning-500',
            'low' => 'bg-info-500',
            default => 'bg-zinc-500',
        };
    }
}
