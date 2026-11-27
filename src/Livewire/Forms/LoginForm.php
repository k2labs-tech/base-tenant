<?php

namespace Base\Tenant\Livewire\Forms;

use Base\Tenant\Facades\EmailCode;
use Base\Tenant\Facades\Security;
use Base\Tenant\Models\EmailLoginCode;
use Base\Tenant\Security\SecurityRule;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // First, validate the credentials
        $credentials = $this->only(['email', 'password']);

        // Check if credentials are valid but don't login yet
        if (! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'form.email' => trans('auth.failed'),
            ]);
        }

        // Get the user
        $user = tenant_user_model()::where('email', $this->email)->first();

        // Somebody whose rule says they sign in with a code does not sign in
        // with a password, even one that is right.
        if ($user && EmailCode::canSignInWithCode($user)) {
            throw ValidationException::withMessages([
                'form.email' => __('base-tenant::passwordless.email_code.use_code'),
            ]);
        }

        // Check if user has 2FA enabled
        if ($user && $user->hasTwoFactorEnabled()) {
            // Store user ID and remember choice in session for 2FA verification
            session([
                '2fa.user_id' => $user->id,
                '2fa.remember' => $this->remember,
            ]);

            // Redirect to 2FA challenge page
            redirect()->route('base-tenant.two-factor.challenge');

            return;
        }

        // No authenticator, but a rule that asks for a second factor and takes
        // a code by email: mail one and ask for it on the same challenge.
        if ($user && EmailCode::enabled() && Security::requiresTwoFactorFor($user)
            && Security::ruleFor($user)->acceptsEmailCodeAsSecondFactor()) {
            session([
                '2fa.user_id' => $user->id,
                '2fa.remember' => $this->remember,
                '2fa.method' => SecurityRule::METHOD_EMAIL_CODE,
            ]);

            EmailCode::send($user, EmailLoginCode::PURPOSE_SECOND_FACTOR, request());

            redirect()->route('base-tenant.two-factor.challenge');

            return;
        }

        // If no 2FA, proceed with normal login
        if (! Auth::attempt($credentials, $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'form.email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}
