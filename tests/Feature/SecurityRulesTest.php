<?php

declare(strict_types=1);

use Base\Tenant\Facades\Security;
use Base\Tenant\Livewire\SecurityPolicyManager as SecurityPolicyManagerComponent;
use Base\Tenant\Security\SecurityRule;
use Livewire\Livewire;

// ---------------------------------------------------------------------
// Compatibilidad
// ---------------------------------------------------------------------

/**
 * Una instalación que nunca escribe una regla tiene que comportarse igual que
 * antes de que existieran: el interruptor de la cuenta es toda la política.
 */
test('sin reglas la regla resuelta es el interruptor de la cuenta', function () {
    $cuenta = $this->createAccount();
    $usuario = $this->createUser($cuenta);

    Security::update($cuenta, ['requireTwoFactor' => true, 'twoFactorGraceHours' => 12]);

    $regla = Security::ruleFor($usuario, $cuenta);

    expect($regla->loginMethod)->toBe('password')
        ->and($regla->secondFactorRequired)->toBeTrue()
        ->and($regla->allowedMethods)->toBe(['totp'])
        ->and($regla->graceHours)->toBe(12)
        ->and($regla->skipEmailVerification)->toBeFalse()
        ->and($regla->appliedScopes)->toBe([]);
});

// ---------------------------------------------------------------------
// Resolución
// ---------------------------------------------------------------------

test('gana la regla más concreta: persona, rol, tipo, cuenta', function () {
    $cuenta = $this->createAccount();
    $this->createRole($cuenta, 'recepcion');
    $usuario = $this->createUser($cuenta, 'recepcion');

    Security::resolveUserTypeUsing(fn (): string => 'staff');

    Security::update($cuenta, ['rules' => [
        ['scope' => 'account', 'second_factor_required' => false, 'grace_days' => 1],
        ['scope' => 'user_type', 'target' => 'staff', 'second_factor_required' => true, 'grace_days' => 2],
        ['scope' => 'role', 'target' => 'recepcion', 'grace_days' => 3],
        ['scope' => 'user', 'target' => (string) $usuario->getKey(), 'allowed_methods' => ['email_code']],
    ]]);

    $regla = Security::ruleFor($usuario, $cuenta);

    // Cada regla cambia sólo lo que dice: el rol fija la gracia, el tipo el
    // segundo factor y la persona los métodos.
    expect($regla->secondFactorRequired)->toBeTrue()
        ->and($regla->graceHours)->toBe(72)
        ->and($regla->allowedMethods)->toBe(['email_code'])
        ->and($regla->appliedScopes)->toBe(['account:', 'user_type:staff', 'role:recepcion', 'user:'.$usuario->getKey()]);
});

test('una regla de tipo sólo casa si la aplicación dice el tipo', function () {
    $cuenta = $this->createAccount();
    $usuario = $this->createUser($cuenta);

    Security::update($cuenta, ['rules' => [
        ['scope' => 'user_type', 'target' => 'guest', 'login_method' => 'email_code'],
    ]]);

    expect(Security::ruleFor($usuario, $cuenta)->loginMethod)->toBe('password');

    Security::resolveUserTypeUsing(fn (): string => 'guest');

    expect(Security::ruleFor($usuario, $cuenta)->loginMethod)->toBe('email_code');
});

test('la regla de otro rol no se aplica', function () {
    $cuenta = $this->createAccount();
    $this->createRole($cuenta, 'limpieza');
    $usuario = $this->createUser($cuenta);

    Security::update($cuenta, ['rules' => [
        ['scope' => 'role', 'target' => 'limpieza', 'second_factor_required' => true],
    ]]);

    expect(Security::ruleFor($usuario, $cuenta)->secondFactorRequired)->toBeFalse();
});

test('las reglas por defecto de la instalación se aplican y la cuenta las sustituye', function () {
    config(['base-tenant.security.default_rules' => [
        ['scope' => 'user_type', 'target' => 'guest', 'login_method' => 'email_code', 'skip_email_verification' => true],
    ]]);

    Security::resolveUserTypeUsing(fn (): string => 'guest');

    $cuenta = $this->createAccount();
    $usuario = $this->createUser($cuenta);

    expect(Security::ruleFor($usuario, $cuenta)->signsInWithEmailCode())->toBeTrue()
        ->and(Security::ruleFor($usuario, $cuenta)->skipEmailVerification)->toBeTrue();

    Security::update($cuenta, ['rules' => [
        ['scope' => 'user_type', 'target' => 'guest', 'login_method' => 'password'],
    ]]);

    // La regla guardada sustituye a la de la instalación entera, no se mezcla.
    expect(Security::ruleFor($usuario, $cuenta)->signsInWithEmailCode())->toBeFalse()
        ->and(Security::ruleFor($usuario, $cuenta)->skipEmailVerification)->toBeFalse();
});

test('una subcuenta puede seguir las reglas de otra', function () {
    $principal = $this->createAccount();
    $subcuenta = $this->createAccount();
    $usuario = $this->createUser($subcuenta);

    Security::update($principal, ['rules' => [
        ['scope' => 'account', 'login_method' => 'email_code'],
    ]]);

    expect(Security::ruleFor($usuario)->loginMethod)->toBe('password');

    Security::resolveRuleAccountUsing(fn ($cuenta) => $cuenta->is($subcuenta) ? $principal : null);

    expect(Security::ruleFor($usuario)->loginMethod)->toBe('email_code');
});

test('una regla mal formada se rechaza', function (array $regla) {
    expect(fn () => Security::normalizeRules([$regla]))->toThrow(InvalidArgumentException::class);
})->with([
    'ámbito desconocido' => [['scope' => 'planeta']],
    'rol sin nombre' => [['scope' => 'role']],
    'método desconocido' => [['scope' => 'account', 'login_method' => 'paloma']],
    'factor desconocido' => [['scope' => 'account', 'allowed_methods' => ['sms']]],
    'gracia negativa' => [['scope' => 'account', 'grace_days' => -1]],
]);

// ---------------------------------------------------------------------
// Doble factor con reglas
// ---------------------------------------------------------------------

test('una regla de rol exige el doble factor aunque la cuenta no', function () {
    $cuenta = $this->createAccount();
    $this->createRole($cuenta, 'jefe');
    $jefe = $this->createUser($cuenta, 'jefe');
    $otro = $this->createUser($cuenta);

    Security::update($cuenta, ['rules' => [
        ['scope' => 'role', 'target' => 'jefe', 'second_factor_required' => true, 'grace_days' => 0],
    ]]);

    // Al guardar la regla empieza el reloj sólo de quien queda cubierto.
    expect($jefe->fresh()->two_factor_required_from)->not->toBeNull()
        ->and($otro->fresh()->two_factor_required_from)->toBeNull();

    $this->travel(1)->minutes();

    expect(Security::twoFactorIsOverdue($jefe->fresh(), $cuenta))->toBeTrue()
        ->and(Security::twoFactorIsOverdue($otro->fresh(), $cuenta))->toBeFalse();
});

test('una regla puede eximir a un tipo de usuario del doble factor de la cuenta', function () {
    $cuenta = $this->createAccount();
    $huesped = $this->createUser($cuenta);
    $huesped->forceFill(['two_factor_required_from' => now()->subYear()])->save();

    Security::resolveUserTypeUsing(fn ($usuario) => $usuario->is($huesped) ? 'guest' : null);
    Security::update($cuenta, [
        'requireTwoFactor' => true,
        'rules' => [['scope' => 'user_type', 'target' => 'guest', 'second_factor_required' => false]],
    ]);

    expect(Security::twoFactorIsOverdue($huesped->fresh(), $cuenta))->toBeFalse();
});

/**
 * El buzón siempre está: quien puede usar un código por email como segundo
 * factor no tiene nada que configurar, así que nunca va con retraso.
 */
test('con el código por email como segundo factor nadie va con retraso', function () {
    $cuenta = $this->createAccount();
    $usuario = $this->createUser($cuenta);
    $usuario->forceFill(['two_factor_required_from' => now()->subYear()])->save();

    Security::update($cuenta, ['rules' => [
        ['scope' => 'account', 'second_factor_required' => true, 'allowed_methods' => ['totp', 'email_code']],
    ]]);

    expect(Security::twoFactorIsOverdue($usuario->fresh(), $cuenta))->toBeFalse();
});

// ---------------------------------------------------------------------
// La pantalla
// ---------------------------------------------------------------------

test('la pantalla guarda reglas por rol y por persona', function () {
    $this->syncPermissions();

    $cuenta = $this->createAccount();
    $this->createRole($cuenta, 'jefe', ['security.view', 'security.update']);
    $usuario = $this->createUser($cuenta, 'jefe');

    $this->actingAsTenant($usuario, $cuenta);

    Livewire::test(SecurityPolicyManagerComponent::class)
        ->call('addRule')
        ->set('rules.0.scope', 'role')
        ->set('rules.0.target', 'jefe')
        ->set('rules.0.second_factor_required', '1')
        ->call('addRule')
        ->set('rules.1.scope', 'user')
        ->set('rules.1.target', strtoupper($usuario->email))
        ->set('rules.1.grace_days', '5')
        ->call('save')
        ->assertHasNoErrors();

    expect(Security::for($cuenta)->rules)->toBe([
        (new SecurityRule('role', 'jefe', secondFactorRequired: true))->toArray(),
        (new SecurityRule('user', (string) $usuario->getKey(), graceDays: 5))->toArray(),
    ]);

    // Al volver, la persona se ve por su email y no por su clave.
    Livewire::test(SecurityPolicyManagerComponent::class)
        ->assertSet('rules.1.target', $usuario->email);
});

test('la pantalla no acepta una persona de fuera de la cuenta', function () {
    $this->syncPermissions();

    $cuenta = $this->createAccount();
    $this->createRole($cuenta, 'jefe', ['security.view', 'security.update']);
    $usuario = $this->createUser($cuenta, 'jefe');
    $ajeno = $this->createUser();

    $this->actingAsTenant($usuario, $cuenta);

    Livewire::test(SecurityPolicyManagerComponent::class)
        ->call('addRule')
        ->set('rules.0.scope', 'user')
        ->set('rules.0.target', $ajeno->email)
        ->call('save')
        ->assertHasErrors('rules.0.target');

    expect(Security::for($cuenta)->rules)->toBe([]);
});
