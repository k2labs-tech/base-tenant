<?php

declare(strict_types=1);

use Base\Tenant\Facades\EmailCode;
use Base\Tenant\Facades\Security;
use Base\Tenant\Livewire\Auth\EmailCodeLogin;
use Base\Tenant\Livewire\Auth\Login;
use Base\Tenant\Livewire\TwoFactorChallenge;
use Base\Tenant\Models\EmailLoginCode;
use Base\Tenant\Notifications\EmailCodeNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();

    RateLimiter::clear('base-tenant:email-code:ip:127.0.0.1');
    RateLimiter::clear('base-tenant:email-code:ip:unknown');
});

/**
 * Una persona que, por regla de su cuenta, entra con código por email.
 */
function usuarioConCodigo(array $regla = [], array $atributos = [])
{
    $prueba = test();
    $cuenta = $prueba->createAccount();

    Security::update($cuenta, ['rules' => [[
        'scope' => 'account',
        'login_method' => 'email_code',
        ...$regla,
    ]]]);

    return $prueba->createUser($cuenta, null, $atributos);
}

/** El código que viajó en el último correo mandado a esa persona. */
function ultimoCodigo($usuario): string
{
    $codigo = null;

    Notification::assertSentTo($usuario, EmailCodeNotification::class, function (EmailCodeNotification $aviso) use (&$codigo): bool {
        $codigo = $aviso->code();

        return true;
    });

    return (string) $codigo;
}

// ---------------------------------------------------------------------
// El código
// ---------------------------------------------------------------------

test('el código es de seis cifras y se guarda con hash, nunca en claro', function () {
    $usuario = usuarioConCodigo();

    EmailCode::request($usuario->email);

    $codigo = ultimoCodigo($usuario);
    $fila = EmailLoginCode::query()->sole();

    expect($codigo)->toMatch('/^\d{6}$/')
        ->and($fila->code)->not->toContain($codigo)
        ->and($fila->code)->toHaveLength(64)
        ->and($fila->expires_at->diffInMinutes(now(), true))->toEqualWithDelta(10, 0.1);
});

test('sólo se manda a quien su regla hace entrar con código', function () {
    $conContrasena = $this->createUser();

    EmailCode::request($conContrasena->email);
    EmailCode::request('nadie@ejemplo.test');

    Notification::assertNothingSent();
    expect(EmailLoginCode::query()->count())->toBe(0);
});

test('un código sirve una sola vez', function () {
    $usuario = usuarioConCodigo();
    EmailCode::request($usuario->email);
    $codigo = ultimoCodigo($usuario);

    expect(EmailCode::verify($usuario, $codigo))->toBeTrue()
        ->and(EmailCode::verify($usuario, $codigo))->toBeFalse();
});

test('un código caducado no sirve', function () {
    $usuario = usuarioConCodigo();
    EmailCode::request($usuario->email);
    $codigo = ultimoCodigo($usuario);

    $this->travel(11)->minutes();

    expect(EmailCode::verify($usuario, $codigo))->toBeFalse();
});

test('tras cinco intentos fallidos ni el código bueno sirve', function () {
    $usuario = usuarioConCodigo();
    EmailCode::request($usuario->email);
    $codigo = ultimoCodigo($usuario);
    $malo = $codigo === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $intento) {
        expect(EmailCode::verify($usuario, $malo))->toBeFalse();
    }

    expect(EmailCode::verify($usuario, $codigo))->toBeFalse()
        ->and(EmailLoginCode::query()->sole()->attempts)->toBe(5);
});

test('pedir otro código anula el anterior', function () {
    $usuario = usuarioConCodigo();

    EmailCode::send($usuario);
    $primero = ultimoCodigo($usuario);

    Notification::fake();
    EmailCode::send($usuario);
    $segundo = ultimoCodigo($usuario);

    expect(EmailCode::verify($usuario, $primero))->toBe($primero === $segundo)
        ->and(EmailCode::verify($usuario, $segundo))->toBe($primero !== $segundo);
});

test('el código de acceso no vale como segundo factor', function () {
    $usuario = usuarioConCodigo();
    EmailCode::send($usuario, EmailLoginCode::PURPOSE_LOGIN);

    expect(EmailCode::verify($usuario, ultimoCodigo($usuario), EmailLoginCode::PURPOSE_SECOND_FACTOR))->toBeFalse();
});

test('el reenvío espera un minuto y hay un tope por hora', function () {
    $email = 'titular@ejemplo.test';

    EmailCode::recordRequest($email);

    expect(EmailCode::tooManyRequests($email))->toBeTrue()
        ->and(EmailCode::secondsUntilRetry($email))->toBeGreaterThan(0);

    $this->travel(61)->seconds();
    expect(EmailCode::tooManyRequests($email))->toBeFalse();

    foreach (range(1, 4) as $vez) {
        $this->travel(61)->seconds();
        EmailCode::recordRequest($email);
    }

    $this->travel(61)->seconds();
    expect(EmailCode::tooManyRequests($email))->toBeTrue();
});

// ---------------------------------------------------------------------
// Verificación del email
// ---------------------------------------------------------------------

test('con skip_email_verification un código válido verifica el email', function () {
    $usuario = usuarioConCodigo(['skip_email_verification' => true], ['email_verified_at' => null]);
    EmailCode::send($usuario);

    EmailCode::verify($usuario, ultimoCodigo($usuario));

    expect($usuario->fresh()->email_verified_at)->not->toBeNull();
});

test('sin esa opción el email sigue sin verificar', function () {
    $usuario = usuarioConCodigo([], ['email_verified_at' => null]);
    EmailCode::send($usuario);

    EmailCode::verify($usuario, ultimoCodigo($usuario));

    expect($usuario->fresh()->email_verified_at)->toBeNull();
});

// ---------------------------------------------------------------------
// La pantalla de acceso con código
// ---------------------------------------------------------------------

test('con el código bueno se entra sin contraseña', function () {
    $usuario = usuarioConCodigo();

    $pantalla = Livewire::test(EmailCodeLogin::class)
        ->set('email', $usuario->email)
        ->call('send')
        ->assertSet('sent', true);

    $pantalla->set('code', ultimoCodigo($usuario))
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(auth()->id())->toBe($usuario->getKey());
});

test('la pantalla responde igual exista o no la dirección', function () {
    Livewire::test(EmailCodeLogin::class)
        ->set('email', 'nadie@ejemplo.test')
        ->call('send')
        ->assertSet('sent', true)
        ->set('code', '123456')
        ->call('verify')
        ->assertHasErrors('code');

    expect(auth()->check())->toBeFalse();
});

test('un código equivocado no deja entrar', function () {
    $usuario = usuarioConCodigo();
    EmailCode::send($usuario);
    $malo = ultimoCodigo($usuario) === '000000' ? '111111' : '000000';

    Livewire::test(EmailCodeLogin::class)
        ->set('email', $usuario->email)
        ->set('sent', true)
        ->set('code', $malo)
        ->call('verify')
        ->assertHasErrors('code');

    expect(auth()->check())->toBeFalse();
});

test('quien tiene doble factor pasa por él aunque entre con código', function () {
    $usuario = usuarioConCodigo([], [
        'two_factor_secret' => encrypt('secreto'),
        'two_factor_confirmed_at' => now(),
    ]);
    EmailCode::send($usuario);

    Livewire::test(EmailCodeLogin::class)
        ->set('email', $usuario->email)
        ->set('sent', true)
        ->set('code', ultimoCodigo($usuario))
        ->call('verify')
        ->assertRedirect(route('base-tenant.two-factor.challenge'));

    expect(auth()->check())->toBeFalse()
        ->and(session('2fa.user_id'))->toBe($usuario->getKey());
});

test('quien entra con código no puede entrar con contraseña', function () {
    $usuario = usuarioConCodigo([], ['password' => Hash::make('contrasena-correcta')]);

    Livewire::test(Login::class)
        ->set('form.email', $usuario->email)
        ->set('form.password', 'contrasena-correcta')
        ->call('login')
        ->assertHasErrors('form.email');

    expect(auth()->check())->toBeFalse();
});

// ---------------------------------------------------------------------
// Como segundo factor
// ---------------------------------------------------------------------

test('con la regla de segundo factor por email la contraseña pide un código', function () {
    $cuenta = $this->createAccount();
    Security::update($cuenta, ['rules' => [[
        'scope' => 'account',
        'second_factor_required' => true,
        'allowed_methods' => ['totp', 'email_code'],
    ]]]);
    $usuario = $this->createUser($cuenta, null, ['password' => Hash::make('contrasena-correcta')]);

    Livewire::test(Login::class)
        ->set('form.email', $usuario->email)
        ->set('form.password', 'contrasena-correcta')
        ->call('login')
        ->assertRedirect(route('base-tenant.two-factor.challenge'));

    expect(auth()->check())->toBeFalse()
        ->and(session('2fa.method'))->toBe('email_code');

    Livewire::test(TwoFactorChallenge::class)
        ->assertSet('usingEmailCode', true)
        ->set('code', ultimoCodigo($usuario))
        ->call('verify')
        ->assertHasNoErrors();

    expect(auth()->id())->toBe($usuario->getKey());
});

test('sin esa regla el reto no ofrece el código por email', function () {
    $usuario = $this->createUser(null, null, [
        'two_factor_secret' => encrypt('secreto'),
        'two_factor_confirmed_at' => now(),
    ]);

    session(['2fa.user_id' => $usuario->getKey()]);

    Livewire::test(TwoFactorChallenge::class)
        ->assertSet('usingEmailCode', false)
        ->call('sendEmailCode')
        ->assertForbidden();

    Notification::assertNothingSent();
});
