<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

function encryptRecoveryCodesMigration(): object
{
    return require __DIR__.'/../../database/migrations/2026_12_23_000001_encrypt_two_factor_recovery_codes.php';
}

test('the migration encrypts plain recovery codes and keeps the same codes', function () {
    $user = $this->createUser();
    $codes = ['abcde-fghij', 'klmno-pqrst'];

    DB::table('users')->where('id', $user->getKey())->update([
        'two_factor_recovery_codes' => json_encode($codes),
    ]);

    encryptRecoveryCodesMigration()->up();

    $stored = DB::table('users')->where('id', $user->getKey())->value('two_factor_recovery_codes');

    expect(json_decode($stored, true))->toBeNull()
        ->and($user->fresh()->two_factor_recovery_codes)->toBe($codes)
        ->and($user->fresh()->invalidateRecoveryCode('abcde-fghij'))->toBeTrue();
});

test('the migration leaves encrypted and empty recovery codes alone', function () {
    $encrypted = $this->createUser();
    $empty = $this->createUser();
    $value = encrypt(json_encode(['abcde-fghij']));

    DB::table('users')->where('id', $encrypted->getKey())->update(['two_factor_recovery_codes' => $value]);
    DB::table('users')->where('id', $empty->getKey())->update(['two_factor_recovery_codes' => null]);

    encryptRecoveryCodesMigration()->up();

    expect(DB::table('users')->where('id', $encrypted->getKey())->value('two_factor_recovery_codes'))->toBe($value)
        ->and(DB::table('users')->where('id', $empty->getKey())->value('two_factor_recovery_codes'))->toBeNull();
});

test('rolling the migration back writes the codes as plain JSON again', function () {
    $user = $this->createUser();

    DB::table('users')->where('id', $user->getKey())->update([
        'two_factor_recovery_codes' => encrypt(json_encode(['abcde-fghij'])),
    ]);

    encryptRecoveryCodesMigration()->down();

    expect(json_decode(DB::table('users')->where('id', $user->getKey())->value('two_factor_recovery_codes'), true))
        ->toBe(['abcde-fghij']);
});
