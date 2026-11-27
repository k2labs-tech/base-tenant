<?php

declare(strict_types=1);

namespace Base\Tenant\Livewire\Auth;

use Base\Tenant\Facades\EmailCode;
use Base\Tenant\Livewire\Attributes\GuestLayout;
use Base\Tenant\Models\EmailLoginCode;
use Base\Tenant\Support\Home;
use Base\Tenant\Support\Module;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Sign in with a code sent by email: the address first, then the six digits.
 *
 * The first step answers the same way whether or not the address belongs to
 * anybody, and the second one fails the same way for a wrong code, an expired
 * one and an address nobody owns.
 */
#[GuestLayout]
class EmailCodeLogin extends Component
{
    public string $email = '';

    public string $code = '';

    public bool $remember = false;

    /** Set once a code has been asked for, whatever the answer was. */
    public bool $sent = false;

    public function mount(): void
    {
        Module::ensure(Module::PASSWORDLESS);

        abort_unless(EmailCode::enabled(), 404);

        $this->email = (string) request()->query('email', '');
    }

    public function render(): View
    {
        return view('base-tenant::livewire.auth.email-code-login', [
            'ttl' => EmailCode::ttlMinutes(),
        ]);
    }

    public function send(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        if (EmailCode::tooManyRequests($this->email, request())) {
            $this->addError('email', __('base-tenant::passwordless.email_code.throttled', [
                'seconds' => EmailCode::secondsUntilRetry($this->email),
            ]));

            return;
        }

        EmailCode::recordRequest($this->email, request());
        EmailCode::request($this->email, request());

        $this->reset('code');
        $this->resetValidation();
        $this->sent = true;
    }

    public function resend(): void
    {
        $this->send();

        if ($this->getErrorBag()->isEmpty()) {
            $this->dispatch('email-code-resent');
        }
    }

    public function changeEmail(): void
    {
        $this->reset('code', 'sent');
        $this->resetValidation();
    }

    public function verify(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'code' => ['required', 'string', 'regex:/^\s*\d{3}\s?\d{3}\s*$/'],
        ]);

        $this->ensureIsNotRateLimited();

        $user = EmailCode::userFor($this->email);

        if ($user === null
            || ! EmailCode::canSignInWithCode($user)
            || ! EmailCode::verify($user, $this->code, EmailLoginCode::PURPOSE_LOGIN)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'code' => __('base-tenant::passwordless.email_code.invalid'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        // The code proves the mailbox, not the second factor. Somebody who set
        // one up still goes through it, as with the magic link.
        if ($user->hasTwoFactorEnabled()) {
            Session::put([
                '2fa.user_id' => $user->getKey(),
                '2fa.remember' => $this->remember,
            ]);

            $this->redirectRoute('base-tenant.two-factor.challenge');

            return;
        }

        Auth::login($user, $this->remember);

        Session::regenerate();

        $this->redirectIntended(default: Home::url(absolute: false));
    }

    /**
     * A ceiling on guesses across codes, by address and IP. Each code already
     * stops at its own limit; this stops somebody asking for a new code and
     * starting over for ever.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 10)) {
            return;
        }

        event(new Lockout(request()));

        throw ValidationException::withMessages([
            'code' => __('base-tenant::passwordless.email_code.throttled', [
                'seconds' => RateLimiter::availableIn($this->throttleKey()),
            ]),
        ]);
    }

    protected function throttleKey(): string
    {
        return 'base-tenant:email-code:verify:'.hash('sha256', mb_strtolower(trim($this->email)).'|'.request()->ip());
    }
}
