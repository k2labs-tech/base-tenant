<?php

declare(strict_types=1);

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Livewire\NotificationBell;
use Base\Tenant\Models\Role;
use Base\Tenant\Models\UserInvite;
use Base\Tenant\Notifications\InviteUserNotification;
use Base\Tenant\Services\InvitationService;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->syncPermissions();
});

test('the notification bell reads in the user\'s language', function () {
    $account = $this->createAccount();
    $user = $this->createUser($account, 'customer-admin');
    $this->actingAsTenant($user, $account);
    app()->setLocale('es');

    Livewire::test(NotificationBell::class)
        ->assertSee(__('base-tenant::notifications.management_title'))
        ->assertSee('Aún no hay notificaciones')
        ->assertSee('Ver todas las notificaciones')
        ->assertDontSee('No notifications yet')
        ->assertDontSee('View all notifications');
});

test('a resent invitation whose sender is gone names no one instead of "Admin"', function () {
    Notification::fake();

    $account = $this->createAccount();
    $inviter = $this->createUser($account, 'customer-admin');
    $role = Role::where('name', 'customer-user')->firstOrFail();

    $invite = Tenant::runFor(
        $account,
        fn (): UserInvite => InvitationService::send('newcomer@example.com', $account->getKey(), $role->getKey(), $inviter)
    );
    $inviter->forceDelete();
    app()->setLocale('es');

    InvitationService::resend($invite->fresh());

    Notification::assertSentOnDemand(InviteUserNotification::class, function (InviteUserNotification $notification, array $channels, object $notifiable) {
        $line = $notification->toMail($notifiable)->introLines[0];

        return str_starts_with($line, 'Un administrador te ha invitado') && ! str_contains($line, 'Admin ');
    });
});
