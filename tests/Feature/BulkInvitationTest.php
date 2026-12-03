<?php

declare(strict_types=1);

use Base\Tenant\Facades\Security;
use Base\Tenant\Facades\Tenant;
use Base\Tenant\Livewire\InvitationManager;
use Base\Tenant\Models\Account;
use Base\Tenant\Models\Role;
use Base\Tenant\Models\UserInvite;
use Base\Tenant\Notifications\InviteUserNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/**
 * The invitation form takes several addresses at once, separated by commas,
 * semicolons or new lines. Every address goes through InvitationService::send,
 * so the domain rule and the expiry apply to each one.
 */
beforeEach(function () {
    $this->syncPermissions();

    Notification::fake();

    $this->account = $this->createAccount();
    $this->admin = $this->createUser($this->account, 'customer-admin');
    $this->role = Tenant::runFor($this->account, fn () => Role::query()->assignable()->nonSystem()->first());

    $this->actingAsTenant($this->admin, $this->account);
});

function invitedEmails(Account $account): array
{
    return UserInvite::query()->forAccount($account)->orderBy('email')->pluck('email')->all();
}

test('one invitation goes out per address, whatever separates them', function () {
    Livewire::test(InvitationManager::class)
        ->set('emails', "ana@example.test, bruno@example.test; carla@example.test\ndaniel@example.test")
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite')
        ->assertHasNoErrors()
        ->assertSet('emails', '')
        ->assertSet('selectedRole', '');

    expect(invitedEmails($this->account))
        ->toBe(['ana@example.test', 'bruno@example.test', 'carla@example.test', 'daniel@example.test']);

    expect(UserInvite::query()->forAccount($this->account)->pluck('role_id')->unique()->all())
        ->toBe([$this->role->id]);

    Notification::assertSentOnDemandTimes(InviteUserNotification::class, 4);
});

test('a single address still works', function () {
    Livewire::test(InvitationManager::class)
        ->set('emails', 'ana@example.test')
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite')
        ->assertHasNoErrors();

    expect(invitedEmails($this->account))->toBe(['ana@example.test']);
});

test('an address repeated in the list is invited once', function () {
    Livewire::test(InvitationManager::class)
        ->set('emails', 'ana@example.test, ANA@example.test,ana@example.test ')
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite');

    expect(invitedEmails($this->account))->toBe(['ana@example.test']);

    Notification::assertSentOnDemandTimes(InviteUserNotification::class, 1);
});

test('members and invalid addresses are left out and kept in the box', function () {
    $member = $this->createUser($this->account, null, ['email' => 'member@example.test']);

    Livewire::test(InvitationManager::class)
        ->set('emails', "ana@example.test\nmember@example.test\nnot-an-address")
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite')
        ->assertHasErrors('emails')
        ->assertSet('emails', "member@example.test\nnot-an-address")
        ->assertSee('member@example.test')
        ->assertSee('not-an-address');

    expect(invitedEmails($this->account))->toBe(['ana@example.test']);
});

test('an address at a domain the account does not allow is refused, the rest go out', function () {
    Security::update($this->account, ['allowedEmailDomains' => ['example.test']]);

    Livewire::test(InvitationManager::class)
        ->set('emails', 'ana@example.test, ada@gmail.com')
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite')
        ->assertHasErrors('emails')
        ->assertSet('emails', 'ada@gmail.com')
        ->assertSee(__('base-tenant::security.email_domain_not_allowed', ['domains' => 'example.test']));

    expect(invitedEmails($this->account))->toBe(['ana@example.test']);
});

test('nothing goes out when no address can be invited', function () {
    Livewire::test(InvitationManager::class)
        ->set('emails', 'not-an-address, still-not')
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite')
        ->assertHasErrors('emails');

    expect(invitedEmails($this->account))->toBe([]);

    Notification::assertNothingSent();
});

test('a list longer than the batch limit is refused as a whole', function () {
    $emails = collect(range(1, InvitationManager::MAX_EMAILS_PER_BATCH + 1))
        ->map(fn (int $n): string => "person{$n}@example.test")
        ->implode(', ');

    Livewire::test(InvitationManager::class)
        ->set('emails', $emails)
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite')
        ->assertHasErrors('emails');

    expect(invitedEmails($this->account))->toBe([]);
});

test('the summary counts what was sent, skipped and invalid', function () {
    $this->createUser($this->account, null, ['email' => 'member@example.test']);

    Livewire::test(InvitationManager::class)
        ->set('emails', 'ana@example.test, bruno@example.test, member@example.test, nope')
        ->set('selectedRole', $this->role->id)
        ->call('sendInvite')
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => ($params['slots']['text'] ?? null)
            === __('base-tenant::invitations.bulk_summary', ['sent' => 2, 'skipped' => 1, 'invalid' => 1]));
});
