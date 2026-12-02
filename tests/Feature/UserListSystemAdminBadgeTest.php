<?php

declare(strict_types=1);

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Livewire\UserManager;
use Livewire\Livewire;

beforeEach(function () {
    $this->syncPermissions();
});

/**
 * In the platform view the accounts column marks system administrators. Being
 * one is users.is_admin: a user without a primary account (left an account,
 * or never finished signing up) is not one.
 */
test('a user without an account is not marked as system administrator', function () {
    $admin = $this->createUser(null, null, ['is_admin' => true, 'account_id' => null, 'name' => 'Platform Staff']);
    $this->createUser(null, null, ['is_admin' => false, 'account_id' => null, 'name' => 'Orphan User']);

    Tenant::clear();
    $this->actingAs($admin);

    $html = Livewire::test(UserManager::class)
        ->assertSee('Orphan User')
        ->html();

    expect(substr_count($html, __('base-tenant::users.system_admin')))->toBe(1)
        ->and($html)->toContain(__('base-tenant::users.no_accounts'));
});
