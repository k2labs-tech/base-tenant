<?php

declare(strict_types=1);

use Base\Tenant\Livewire\EditUser;
use Base\Tenant\Livewire\Preferences;
use Base\Tenant\Models\User;
use Base\Tenant\Support\NumberSeparators;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->syncPermissions();
});

test('with no preference an English speaker reads numbers the English way', function () {
    $user = User::factory()->create(['locale' => 'en', 'decimals_separator' => null, 'thousands_separator' => null]);

    expect($user->applyCurrencyFormat(1234.56))->toBe('1,234.56');
});

test('with no preference a Spanish speaker reads numbers the Spanish way', function () {
    $user = User::factory()->create(['locale' => 'es', 'decimals_separator' => null, 'thousands_separator' => null]);

    expect($user->applyCurrencyFormat(1234.56))->toBe('1.234,56');
});

test('new users have no number format preference', function () {
    $user = User::factory()->create()->fresh();

    expect($user->decimals_separator)->toBeNull()
        ->and($user->thousands_separator)->toBeNull();
});

test('a format the user picked wins over their language', function () {
    $english = User::factory()->create(['locale' => 'en', 'decimals_separator' => ',', 'thousands_separator' => '.']);
    $spanish = User::factory()->create(['locale' => 'es', 'decimals_separator' => '.', 'thousands_separator' => ' ']);

    expect($english->applyCurrencyFormat(1234.56))->toBe('1.234,56')
        ->and($spanish->applyCurrencyFormat(1234.56))->toBe('1 234.56');
});

test('picking only the decimal separator never leaves both separators equal', function () {
    $user = User::factory()->create(['locale' => 'en', 'decimals_separator' => ',', 'thousands_separator' => null]);

    expect($user->applyCurrencyFormat(1234.56))->toBe('1.234,56');
});

test('without intl the separators come from the language', function () {
    expect(NumberSeparators::fallbackFor('en'))->toBe(['.', ','])
        ->and(NumberSeparators::fallbackFor('es'))->toBe([',', '.'])
        ->and(NumberSeparators::fallbackFor('es_ES'))->toBe([',', '.'])
        ->and(NumberSeparators::fallbackFor('pt-BR'))->toBe([',', '.'])
        ->and(NumberSeparators::fallbackFor('xx'))->toBe(['.', ',']);
});

test('the preferences form stores automatic as no preference', function () {
    $user = $this->createUser(null, null, ['locale' => 'en', 'decimals_separator' => ',', 'thousands_separator' => '.']);

    $this->actingAs($user);

    Livewire::test(Preferences::class)
        ->assertSet('decimals_separator', ',')
        ->set('decimals_separator', '')
        ->set('thousands_separator', '')
        ->call('updatePreferences')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->decimals_separator)->toBeNull()
        ->and($user->thousands_separator)->toBeNull()
        ->and($user->applyCurrencyFormat(1234.56))->toBe('1,234.56');
});

test('the preferences form shows a user without preference as automatic', function () {
    $user = $this->createUser(null, null, ['locale' => 'es']);

    $this->actingAs($user);

    Livewire::test(Preferences::class)
        ->assertSet('decimals_separator', '')
        ->assertSet('thousands_separator', '')
        ->assertSee(__('base-tenant::app.profile.separator_automatic'));
});

test('the preferences form keeps a space as a real choice', function () {
    $user = $this->createUser(null, null, ['locale' => 'en']);

    $this->actingAs($user);

    Livewire::test(Preferences::class)
        ->set('thousands_separator', ' ')
        ->call('updatePreferences')
        ->assertHasNoErrors();

    expect($user->fresh()->thousands_separator)->toBe(' ');
});

test('an admin can set a user number format back to automatic', function () {
    $account = $this->createAccount();
    $admin = $this->createUser($account, 'customer-admin');
    $target = $this->createUser($account, 'customer-user', ['decimals_separator' => ',', 'thousands_separator' => '.']);

    $this->actingAsTenant($admin, $account);

    Livewire::test(EditUser::class, ['user' => $target])
        ->set('decimals_separator', '')
        ->set('thousands_separator', '')
        ->call('updatePreferences')
        ->assertHasNoErrors();

    expect($target->fresh()->decimals_separator)->toBeNull()
        ->and($target->fresh()->thousands_separator)->toBeNull();
});

test('the migration turns the old default pair into no preference and keeps real choices', function () {
    $default = User::factory()->create();
    $chosen = User::factory()->create();
    $half = User::factory()->create();

    DB::table('users')->where('id', $default->id)->update(['decimals_separator' => ',', 'thousands_separator' => '.']);
    DB::table('users')->where('id', $chosen->id)->update(['decimals_separator' => '.', 'thousands_separator' => ',']);
    DB::table('users')->where('id', $half->id)->update(['decimals_separator' => ',', 'thousands_separator' => ' ']);

    $migration = require __DIR__.'/../../database/migrations/2026_12_16_000001_make_number_separators_follow_the_locale.php';
    $migration->up();

    expect($default->fresh()->decimals_separator)->toBeNull()
        ->and($default->fresh()->thousands_separator)->toBeNull()
        ->and($chosen->fresh()->decimals_separator)->toBe('.')
        ->and($chosen->fresh()->thousands_separator)->toBe(',')
        ->and($half->fresh()->decimals_separator)->toBe(',')
        ->and($half->fresh()->thousands_separator)->toBe(' ');
});
