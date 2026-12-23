<?php

declare(strict_types=1);

use Base\Tenant\Livewire\TwoFactorAuthentication;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

/**
 * Each recovery code gets a user past two-factor authentication, so the
 * profile screen only shows them right after they are generated, or after
 * the current password is typed again.
 */
beforeEach(function () {
    $this->withoutVite();

    $this->user = $this->createUser();
    $this->user->enableTwoFactorAuthentication('JBSWY3DPEHPK3PXP');
    $this->user->confirmTwoFactorAuthentication();

    $this->codes = $this->user->fresh()->two_factor_recovery_codes;

    $this->actingAs($this->user);

    RateLimiter::clear('two-factor-recovery-codes:'.$this->user->getKey());
});

test('rendering the screen with two-factor on carries no recovery code', function () {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->assertSet('recoveryCodes', [])
        ->assertSet('recoveryCodesRevealed', false);

    // The raw HTML includes the Livewire snapshot, so this covers both.
    foreach ($this->codes as $code) {
        $component->assertDontSeeHtml($code);
    }
});

test('viewing the codes asks for the password first', function () {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal')
        ->assertSet('showRecoveryCodesPasswordModal', true)
        ->assertSet('recoveryCodes', [])
        ->set('password', 'password')
        ->call('confirmRecoveryCodesPassword')
        ->assertHasNoErrors()
        ->assertSet('showRecoveryCodesPasswordModal', false)
        ->assertSet('showRecoveryCodesModal', true)
        ->assertSet('recoveryCodes', $this->codes);

    foreach ($this->codes as $code) {
        $component->assertSee($code);
    }

    expect($this->user->fresh()->two_factor_recovery_codes)->toBe($this->codes);
});

test('a wrong password reveals nothing', function () {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal')
        ->set('password', 'wrong-password')
        ->call('confirmRecoveryCodesPassword')
        ->assertHasErrors('password')
        ->assertSet('recoveryCodes', [])
        ->assertSet('recoveryCodesRevealed', false)
        ->assertSet('showRecoveryCodesModal', false);

    $component->assertSee(__('base-tenant::auth.password'));

    foreach ($this->codes as $code) {
        $component->assertDontSee($code);
    }
});

test('the password is throttled after too many attempts', function () {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal');

    foreach (range(1, 5) as $attempt) {
        $component->set('password', 'wrong-password')->call('confirmRecoveryCodesPassword');
    }

    // Even the right password is refused while the lock lasts.
    $component->set('password', 'password')
        ->call('confirmRecoveryCodesPassword')
        ->assertHasErrors('password')
        ->assertSet('recoveryCodes', []);

    expect($component->errors()->first('password'))
        ->toStartWith(str(__('base-tenant::auth.2fa.recovery_codes_throttle'))->before(':seconds')->toString());
});

test('regenerating the codes needs the password and changes them', function () {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->call('openRegenerateRecoveryCodesModal')
        ->set('password', 'password')
        ->call('confirmRecoveryCodesPassword')
        ->assertHasNoErrors();

    $stored = $this->user->fresh()->two_factor_recovery_codes;

    expect($stored)->not->toBe($this->codes)->toHaveCount(8);

    $component->assertSet('recoveryCodes', $stored)
        ->assertSet('showRecoveryCodesModal', true);
});

test('regenerating with a wrong password changes nothing', function () {
    Livewire::test(TwoFactorAuthentication::class)
        ->call('openRegenerateRecoveryCodesModal')
        ->set('password', 'wrong-password')
        ->call('confirmRecoveryCodesPassword')
        ->assertHasErrors('password')
        ->assertSet('recoveryCodes', []);

    expect($this->user->fresh()->two_factor_recovery_codes)->toBe($this->codes);
});

test('the old regenerate action no longer exists to skip the password', function () {
    expect(fn () => Livewire::test(TwoFactorAuthentication::class)->call('regenerateRecoveryCodes'))
        ->toThrow(Exception::class);

    expect($this->user->fresh()->two_factor_recovery_codes)->toBe($this->codes);
});

test('the browser cannot turn a view into a regeneration or reveal the codes itself', function (string $property, mixed $value) {
    expect(fn () => Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal')
        ->set($property, $value))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    expect($this->user->fresh()->two_factor_recovery_codes)->toBe($this->codes);
})->with([
    'intent' => ['recoveryCodesIntent', 'regenerate'],
    'reveal flag' => ['recoveryCodesRevealed', true],
]);

test('the password modal without an intent does nothing', function () {
    Livewire::test(TwoFactorAuthentication::class)
        ->set('password', 'password')
        ->call('confirmRecoveryCodesPassword')
        ->assertSet('recoveryCodes', [])
        ->assertSet('showRecoveryCodesModal', false);
});

test('the codes are shown right after enabling two-factor', function () {
    $user = $this->createUser();
    $this->actingAs($user);

    $component = Livewire::test(TwoFactorAuthentication::class)->call('openEnableModal');

    $code = (new Google2FA)->getCurrentOtp($component->get('secret'));

    $component->set('confirmationCode', $code)
        ->set('password', 'password')
        ->call('enable')
        ->assertHasNoErrors()
        ->assertSet('showRecoveryCodesModal', true)
        ->assertSet('recoveryCodesRevealed', true);

    $stored = $user->fresh()->two_factor_recovery_codes;

    expect($stored)->toHaveCount(8);
    $component->assertSet('recoveryCodes', $stored);

    foreach ($stored as $recoveryCode) {
        $component->assertSee($recoveryCode);
    }
});

test('closing the codes modal clears them', function (string $how) {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal')
        ->set('password', 'password')
        ->call('confirmRecoveryCodesPassword')
        ->assertSet('recoveryCodes', $this->codes);

    $how === 'button'
        ? $component->call('closeRecoveryCodes')
        : $component->set('showRecoveryCodesModal', false);

    $component->assertSet('recoveryCodes', [])
        ->assertSet('recoveryCodesRevealed', false)
        ->assertSet('showRecoveryCodesModal', false);

    foreach ($this->codes as $code) {
        $component->assertDontSee($code);
    }
})->with(['button', 'modal dismissed']);

test('downloading without revealing the codes is refused', function () {
    Livewire::test(TwoFactorAuthentication::class)
        ->call('downloadRecoveryCodes')
        ->assertForbidden();
});

test('downloading after closing the modal is refused', function () {
    Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal')
        ->set('password', 'password')
        ->call('confirmRecoveryCodesPassword')
        ->call('closeRecoveryCodes')
        ->call('downloadRecoveryCodes')
        ->assertForbidden();
});

test('the download holds the stored codes and ignores a forged list', function () {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal')
        ->set('password', 'password')
        ->call('confirmRecoveryCodesPassword');

    // The browser cannot rewrite the codes it was sent.
    expect(fn () => $component->set('recoveryCodes', ['FORGED-CODE']))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    $component->call('downloadRecoveryCodes')
        ->assertFileDownloaded('recovery-codes-'.date('Y-m-d').'.txt', implode("\n", $this->codes));
});

test('the download reads the codes from storage, not from the component', function () {
    $component = Livewire::test(TwoFactorAuthentication::class)
        ->call('openViewRecoveryCodesModal')
        ->set('password', 'password')
        ->call('confirmRecoveryCodesPassword');

    // Codes changed elsewhere (another tab) after this one revealed them.
    $this->user->fresh()->regenerateRecoveryCodes();
    $stored = $this->user->fresh()->two_factor_recovery_codes;

    $component->call('downloadRecoveryCodes')
        ->assertFileDownloaded('recovery-codes-'.date('Y-m-d').'.txt', implode("\n", $stored));
});
