<?php

declare(strict_types=1);

namespace Base\Tenant\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The six-digit code itself.
 *
 * Mail only, never stored in the database notification list, for the same
 * reason as the magic link: it is a live credential, and the bell is a place a
 * shoulder-surfer can read. Sent in the person's own language.
 */
class EmailCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $code,
        protected int $ttlMinutes,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('base-tenant::passwordless.email_code.mail.subject', ['app' => config('app.name'), 'code' => $this->code]))
            ->greeting(__('base-tenant::passwordless.email_code.mail.greeting'))
            ->line(__('base-tenant::passwordless.email_code.mail.line'))
            ->line("**{$this->code}**")
            ->line(__('base-tenant::passwordless.email_code.mail.expiry', ['minutes' => $this->ttlMinutes]))
            ->line(__('base-tenant::passwordless.email_code.mail.ignore'));
    }

    /** For tests and for hosts that render their own mail. */
    public function code(): string
    {
        return $this->code;
    }
}
