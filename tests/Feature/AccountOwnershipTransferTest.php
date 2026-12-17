<?php

declare(strict_types=1);

use Base\Tenant\Livewire\EditAccount;
use Base\Tenant\Models\Account;
use Base\Tenant\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * An account with its owner and a second admin who is not the owner, both
 * allowed to edit the account.
 *
 * @return array{0: Account, 1: User, 2: User}
 */
function accountWithOwnerAndAdmin(object $test): array
{
    // The TestCase helpers are protected: run them as the test itself.
    return (function (): array {
        $this->syncPermissions();

        $account = $this->createAccount();
        $this->createRole($account, 'account-admin', ['accounts.view', 'accounts.update']);

        $owner = $this->createUser($account, 'account-admin');
        $admin = $this->createUser($account, 'account-admin');

        $account->update(['user_id' => $owner->getKey()]);

        return [$account->fresh(), $owner, $admin];
    })->call($test);
}

test('the owner can transfer the account to another member', function () {
    [$account, $owner, $admin] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($owner, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->set('selected_owner_id', $admin->getKey())
        ->call('saveAccount')
        ->assertHasNoErrors();

    expect($account->fresh()->user_id)->toBe($admin->getKey());
});

test('an admin who is not the owner cannot transfer the account', function () {
    [$account, $owner, $admin] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($admin, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->set('selected_owner_id', $admin->getKey())
        ->call('saveAccount')
        ->assertForbidden();

    expect($account->fresh()->user_id)->toBe($owner->getKey());
});

test('an admin who is not the owner cannot clear the owner', function () {
    [$account, $owner, $admin] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($admin, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->set('selected_owner_id', '')
        ->call('saveAccount')
        ->assertForbidden();

    expect($account->fresh()->user_id)->toBe($owner->getKey());
});

test('an admin who is not the owner still edits the rest of the account', function () {
    [$account, $owner, $admin] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($admin, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->set('name', 'Renamed')
        ->call('saveAccount')
        ->assertHasNoErrors();

    expect($account->fresh())
        ->name->toBe('Renamed')
        ->user_id->toBe($owner->getKey());
});

test('the owner field is disabled with an explanation for an admin who is not the owner', function () {
    [$account, , $admin] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($admin, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->assertViewHas('canTransferOwnership', false)
        ->assertSee(__('base-tenant::accounts.owner_transfer_restricted'));
});

test('the owner sees the owner field enabled', function () {
    [$account, $owner] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($owner, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->assertViewHas('canTransferOwnership', true)
        ->assertDontSee(__('base-tenant::accounts.owner_transfer_restricted'));
});

test('the owner cannot hand the account to a user outside it', function () {
    [$account, $owner] = accountWithOwnerAndAdmin($this);
    $outsider = $this->createUser($this->createAccount());

    $this->actingAsTenant($owner, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->set('selected_owner_id', $outsider->getKey())
        ->call('saveAccount')
        ->assertHasErrors(['selected_owner_id']);

    expect($account->fresh()->user_id)->toBe($owner->getKey());
});

test('the owner select lists only the account members to its admins', function () {
    [$account, $owner, $admin] = accountWithOwnerAndAdmin($this);
    $outsider = $this->createUser($this->createAccount());

    $this->actingAsTenant($owner, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->assertViewHas('users', fn ($users): bool => $users->pluck('id')->sort()->values()->all()
            === collect([$owner->getKey(), $admin->getKey()])->sort()->values()->all())
        ->assertDontSee($outsider->email);
});

test('the owner of another account cannot transfer this one', function () {
    [$account, $owner] = accountWithOwnerAndAdmin($this);
    [$otherAccount, $otherOwner] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($otherOwner, $otherAccount);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->assertForbidden();

    expect(auth()->user()->can('transferOwnership', $account))->toBeFalse()
        ->and($account->fresh()->user_id)->toBe($owner->getKey());
});

test('the create mode flag cannot be flipped from the browser', function () {
    [$account, , $admin] = accountWithOwnerAndAdmin($this);

    $this->actingAsTenant($admin, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->set('isCreateMode', true);
})->throws(CannotUpdateLockedPropertyException::class);

test('a system administrator keeps transferring any account to any user', function () {
    [$account, $owner] = accountWithOwnerAndAdmin($this);
    $outsider = $this->createUser($this->createAccount());
    $systemAdmin = $this->createUser($this->createAccount(), null, ['is_admin' => true]);

    $this->actingAsTenant($systemAdmin, $account);

    Livewire::test(EditAccount::class, ['account' => $account])
        ->assertViewHas('canTransferOwnership', true)
        ->set('selected_owner_id', $outsider->getKey())
        ->call('saveAccount')
        ->assertHasNoErrors();

    expect($account->fresh()->user_id)->toBe($outsider->getKey());
});

test('nobody but a system administrator transfers an account without an owner', function () {
    [$account, , $admin] = accountWithOwnerAndAdmin($this);
    $account->update(['user_id' => null]);

    expect($admin->can('transferOwnership', $account->fresh()))->toBeFalse();
});
