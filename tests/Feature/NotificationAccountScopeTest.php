<?php

declare(strict_types=1);

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Livewire\NotificationBell;
use Base\Tenant\Livewire\Notifications\Index as NotificationsIndex;
use Base\Tenant\Models\User;
use Base\Tenant\Notifications\BaseTenantNotification;
use Base\Tenant\Services\NotificationService;
use Base\Tenant\Support\JsonText;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->syncPermissions();

    // One person in two accounts, with a notification about each account and
    // one about no account at all.
    $this->first = $this->createAccount();
    $this->second = $this->createAccount();

    $this->member = $this->createUser($this->first, 'customer-admin');
    $this->member->accounts()->syncWithoutDetaching([$this->second->getKey()]);

    $this->member->notify(new AccountScopedTestNotification('First account news', $this->first->getKey()));
    $this->member->notify(new AccountScopedTestNotification('Second account news', $this->second->getKey()));
    $this->member->notify(new AccountScopedTestNotification('Your data export is ready', null));
});

function notificationTitled(User $user, string $title): DatabaseNotification
{
    return $user->notifications()->get()->first(fn ($notification) => $notification->data['title'] === $title);
}

test('the bell shows only the current account notifications and the ones about no account', function () {
    $this->actingAsTenant($this->member, $this->first);

    $bell = Livewire::test(NotificationBell::class);

    expect(collect($bell->get('recentNotifications'))->pluck('title')->sort()->values()->all())
        ->toBe(['First account news', 'Your data export is ready'])
        ->and($bell->get('unreadCount'))->toBe(2);
});

test('switching account switches what the bell shows', function () {
    $this->actingAsTenant($this->member, $this->second);

    $bell = Livewire::test(NotificationBell::class);

    expect(collect($bell->get('recentNotifications'))->pluck('title')->sort()->values()->all())
        ->toBe(['Second account news', 'Your data export is ready'])
        ->and($bell->get('unreadCount'))->toBe(2);
});

test('with no account in context every notification is visible', function () {
    Tenant::forget();
    $this->actingAs($this->member);

    expect(NotificationService::visibleTo($this->member)->count())->toBe(3)
        ->and(NotificationService::getUnreadCount($this->member))->toBe(3);
});

test('mark all as read leaves the other account notifications unread', function () {
    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationBell::class)
        ->call('markAllAsRead')
        ->assertSet('unreadCount', 0);

    expect(notificationTitled($this->member, 'First account news')->read_at)->not->toBeNull()
        ->and(notificationTitled($this->member, 'Your data export is ready')->read_at)->not->toBeNull()
        ->and(notificationTitled($this->member, 'Second account news')->read_at)->toBeNull();
});

test('the bell cannot mark as read a notification of another user', function () {
    $stranger = $this->createUser($this->first, 'customer-admin');
    $stranger->notify(new AccountScopedTestNotification('Not yours', $this->first->getKey()));
    $theirs = notificationTitled($stranger, 'Not yours');

    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationBell::class)->call('markAsRead', $theirs->id);

    expect($theirs->fresh()->read_at)->toBeNull();
});

test('the notifications page cannot mark as read a notification of another user', function () {
    $stranger = $this->createUser($this->first, 'customer-admin');
    $stranger->notify(new AccountScopedTestNotification('Not yours', $this->first->getKey()));
    $theirs = notificationTitled($stranger, 'Not yours');

    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationsIndex::class)
        ->call('markAsRead', $theirs->id)
        ->set('selectedNotifications', [$theirs->id])
        ->call('markSelectedAsRead');

    expect($theirs->fresh()->read_at)->toBeNull();
});

test('mark as read ignores a notification of another account of the same user', function () {
    $other = notificationTitled($this->member, 'Second account news');

    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationBell::class)->call('markAsRead', $other->id);

    expect($other->fresh()->read_at)->toBeNull();
});

test('the mark as read endpoint answers 404 for a notification of another user', function () {
    $stranger = $this->createUser($this->first, 'customer-admin');
    $stranger->notify(new AccountScopedTestNotification('Not yours', $this->first->getKey()));
    $theirs = notificationTitled($stranger, 'Not yours');

    $this->actingAsTenant($this->member, $this->first);

    $this->post(route('base-tenant.notifications.mark-as-read', $theirs->id))->assertNotFound();

    expect($theirs->fresh()->read_at)->toBeNull();

    $mine = notificationTitled($this->member, 'First account news');

    $this->post(route('base-tenant.notifications.mark-as-read', $mine->id))->assertOk();

    expect($mine->fresh()->read_at)->not->toBeNull();
});

test('the mark all as read endpoint only touches the current account', function () {
    $this->actingAsTenant($this->member, $this->first);

    $this->post(route('base-tenant.notifications.mark-all-read'))->assertOk();

    expect(notificationTitled($this->member, 'Second account news')->read_at)->toBeNull()
        ->and(notificationTitled($this->member, 'First account news')->read_at)->not->toBeNull();
});

test('the notifications page lists and counts only the current account notifications', function () {
    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationsIndex::class)
        ->assertSee('First account news')
        ->assertSee('Your data export is ready')
        ->assertDontSee('Second account news')
        ->assertViewHas('unreadCount', 2);
});

test('the notifications page searches the title and filters by priority', function () {
    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationsIndex::class)
        ->set('search', 'FIRST account')
        ->assertSee('First account news')
        ->assertDontSee('Your data export is ready')
        ->set('search', '')
        ->set('filterPriority', 'high')
        ->assertDontSee('First account news');
});

test('a key of a text column is cast on PostgreSQL only', function () {
    $key = JsonText::key('data', 'title');

    if (DB::connection()->getDriverName() === 'pgsql') {
        expect($key->getValue(DB::connection()->getQueryGrammar()))->toBe('("data"::jsonb)->>\'title\'');
    } else {
        expect($key)->toBe('data->title');
    }
});

test('deleting the selection skips notifications of another user or account', function () {
    $stranger = $this->createUser($this->first, 'customer-admin');
    $stranger->notify(new AccountScopedTestNotification('Not yours', $this->first->getKey()));
    $theirs = notificationTitled($stranger, 'Not yours');
    $otherAccount = notificationTitled($this->member, 'Second account news');
    $mine = notificationTitled($this->member, 'First account news');

    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationsIndex::class)
        ->set('selectedNotifications', [$theirs->id, $otherAccount->id, $mine->id])
        ->call('deleteSelected');

    expect(DatabaseNotification::find($theirs->id))->not->toBeNull()
        ->and(DatabaseNotification::find($otherAccount->id))->not->toBeNull()
        ->and(DatabaseNotification::find($mine->id))->toBeNull();
});

test('the browser cannot rewrite what the bell shows', function () {
    $this->actingAsTenant($this->member, $this->first);

    Livewire::test(NotificationBell::class)->set('unreadCount', 99);
})->throws(CannotUpdateLockedPropertyException::class);

test('a tenant notification records the account in context, unless it names one', function () {
    Tenant::runFor($this->first, fn () => $this->member->notify(new TenantTestNotification('Stamped')));
    Tenant::runFor($this->first, fn () => $this->member->notify(new TenantTestNotification('Named', $this->second->getKey())));

    expect(notificationTitled($this->member, 'Stamped')->data['account_id'])->toBe($this->first->getKey())
        ->and(notificationTitled($this->member, 'Named')->data['account_id'])->toBe($this->second->getKey());
});

/**
 * A database notification about the given account, or about no account.
 */
class AccountScopedTestNotification extends Notification
{
    public function __construct(private string $title, private ?string $accountId) {}

    /** @return array<int, string> */
    public function via(mixed $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(mixed $notifiable): array
    {
        return array_filter([
            'title' => $this->title,
            'message' => '',
            NotificationService::ACCOUNT_KEY => $this->accountId,
        ], fn ($value) => $value !== null);
    }
}

/**
 * The smallest BaseTenantNotification.
 */
class TenantTestNotification extends BaseTenantNotification
{
    public function __construct(string $title, ?string $accountId = null)
    {
        $this->title = $title;
        $this->message = '';
        $this->actionUrl = '#';
        $this->category = 'test';
        $this->causer = [];
        $this->project = [];
        $this->accountId = $accountId;
    }
}
