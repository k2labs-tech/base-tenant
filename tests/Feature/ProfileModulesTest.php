<?php

declare(strict_types=1);

/**
 * The profile page embeds blocks owned by optional modules. Each of those
 * components refuses to mount when its module is off, so the page has to leave
 * the block out rather than take the whole profile down with it.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->syncPermissions();
});

test('the profile page still opens with the security and passwordless modules off', function () {
    config([
        'base-tenant.security.enabled' => false,
        'base-tenant.passwordless.enabled' => false,
    ]);

    $account = $this->createAccount();
    $user = $this->createUser($account, 'customer-admin');

    $this->actingAsTenant($user, $account);

    $this->get(route('base-tenant.profile'))
        ->assertOk()
        ->assertDontSeeLivewire('base-tenant.profile.active-sessions')
        ->assertDontSeeLivewire('base-tenant.profile.passkeys');
});

test('the profile page shows those blocks while their modules are on', function () {
    config([
        'base-tenant.security.enabled' => true,
        'base-tenant.passwordless.enabled' => true,
    ]);

    $account = $this->createAccount();
    $user = $this->createUser($account, 'customer-admin');

    $this->actingAsTenant($user, $account);

    $this->get(route('base-tenant.profile'))
        ->assertOk()
        ->assertSeeLivewire('base-tenant.profile.active-sessions')
        ->assertSeeLivewire('base-tenant.profile.passkeys');
});
