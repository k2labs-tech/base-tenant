<?php

namespace Base\Tenant\Services;

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Support\JsonText;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Key of the notification data that names the account it is about.
     *
     * A notification without it is about the person rather than an account
     * (their personal data export, say), so it shows in every account.
     */
    public const ACCOUNT_KEY = 'account_id';

    /**
     * The user's notifications that belong in the account in context: the
     * ones about that account, plus the ones about no account at all.
     *
     * A person in several accounts would otherwise see every account's
     * notifications mixed together, and their links would open in whichever
     * account happens to be current. With no account in context there is
     * nothing to tell apart, so every notification is visible.
     *
     * @param  mixed  $user  User model instance
     */
    public static function visibleTo($user)
    {
        return static::scopeToCurrentAccount($user->notifications());
    }

    /**
     * Narrow a notifications query to the account in context.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function scopeToCurrentAccount($query)
    {
        $accountId = Tenant::currentId();

        if ($accountId === null) {
            return $query;
        }

        $column = JsonText::key('data', self::ACCOUNT_KEY);

        return $query->where(fn ($inner) => $inner
            ->where($column, $accountId)
            ->orWhereNull($column));
    }

    /**
     * Notify all users with access to a project (excluding the causer)
     * Uses $project->getAllMembers() which includes:
     * - ProjectAdmins (account-level access)
     * - Collaborators explicitly assigned to the project
     *
     * @param  mixed  $project  Project model instance
     * @param  \Illuminate\Notifications\Notification  $notification  Notification instance
     * @param  mixed  $causer  User who triggered the action
     */
    public static function notifyProjectUsers($project, $notification, $causer): void
    {
        $recipients = $project->getAllMembers()
            ->where('id', '!=', $causer->id);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, $notification);
    }

    /**
     * Notify specific users
     * Used when you already have the exact list of recipients
     *
     * @param  array  $users  Array of User model instances
     * @param  \Illuminate\Notifications\Notification  $notification  Notification instance
     */
    public static function notifySpecificUsers(array $users, $notification): void
    {
        if (empty($users)) {
            return;
        }

        Notification::send($users, $notification);
    }

    /**
     * Get unread notification count for a user
     *
     * @param  mixed  $user  User model instance
     */
    public static function getUnreadCount($user): int
    {
        return static::visibleTo($user)->whereNull('read_at')->count();
    }

    /**
     * Mark one notification as read.
     *
     * The id comes from the browser, so it is only looked up among the
     * notifications the user can see: an id that belongs to someone else, or
     * to another of the user's accounts, is ignored.
     *
     * @param  mixed  $user  User model instance
     * @param  string  $notificationId  Notification UUID
     * @return bool Whether a notification was found and marked
     */
    public static function markAsRead($user, string $notificationId): bool
    {
        $notification = static::visibleTo($user)->whereKey($notificationId)->first();

        $notification?->markAsRead();

        return $notification !== null;
    }

    /**
     * Mark every notification the user can see in the account in context as
     * read. The other accounts' notifications stay unread for when the user
     * switches to them.
     *
     * @param  mixed  $user  User model instance
     */
    public static function markAllAsRead($user): void
    {
        static::visibleTo($user)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
