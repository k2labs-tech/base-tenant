<?php

declare(strict_types=1);

use Base\Tenant\Models\User;
use Illuminate\Support\Facades\Schema;
use PragmaRX\Google2FA\Google2FA;

test('the two-factor secret column takes an encrypted secret of any length', function () {
    // SQLite ignores varchar lengths, so the column type is what is checked:
    // a varchar(255) refuses about half of the encrypted secrets on MySQL.
    expect(Schema::getColumnType('users', 'two_factor_secret'))->toBe('text');
});

test('turning two-factor authentication on keeps the secret whatever its encrypted length', function () {
    $user = User::factory()->create();
    $google2fa = new Google2FA;

    // Encrypted 32-character secrets land on both sides of 255 characters.
    foreach (range(1, 20) as $attempt) {
        $secret = $google2fa->generateSecretKey();

        $user->enableTwoFactorAuthentication($secret);
        expect($user->fresh()->two_factor_secret)->toBe($secret);
    }
});
