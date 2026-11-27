<?php

declare(strict_types=1);

namespace Base\Tenant\Passwordless;

use Base\Tenant\Facades\Security;
use Base\Tenant\Models\EmailLoginCode;
use Base\Tenant\Models\User;
use Base\Tenant\Notifications\EmailCodeNotification;
use Base\Tenant\Services\ActivityLogService;
use Base\Tenant\Support\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Six-digit codes sent by email: a way of signing in without a password, and
 * a second factor that needs nothing set up beforehand.
 *
 * What keeps six digits safe is the arithmetic around them, and each piece has
 * a test: a code lives ten minutes, takes five guesses, is replaced by the next
 * one and works once; a person can ask for only so many an hour.
 */
class EmailCodeManager
{
    public function enabled(): bool
    {
        return Module::enabled(Module::PASSWORDLESS)
            && (bool) config('base-tenant.passwordless.email_codes.enabled', true);
    }

    public function ttlMinutes(): int
    {
        return max(1, (int) config('base-tenant.passwordless.email_codes.ttl_minutes', 10));
    }

    public function maxAttempts(): int
    {
        return max(1, (int) config('base-tenant.passwordless.email_codes.max_attempts', 5));
    }

    public function resendSeconds(): int
    {
        return max(0, (int) config('base-tenant.passwordless.email_codes.resend_seconds', 60));
    }

    /**
     * Mail a sign-in code, if the address belongs to somebody whose rule says
     * they sign in that way.
     *
     * Returns nothing on purpose, like the magic link: the screen says the
     * same sentence whether or not the address exists. And it only sends to
     * people whose rule is `email_code`, so the form is not a way around the
     * password of everybody else.
     */
    public function request(string $email, ?Request $request = null): void
    {
        $user = $this->userFor($email);

        if ($user === null || ! $this->canSignInWithCode($user)) {
            return;
        }

        $this->send($user, EmailLoginCode::PURPOSE_LOGIN, $request);
    }

    public function canSignInWithCode(User $user): bool
    {
        return $this->enabled() && Security::ruleFor($user)->signsInWithEmailCode();
    }

    /**
     * Mail a fresh code. Any earlier code for the same purpose stops working,
     * so only the newest email in the inbox is ever the right one.
     */
    public function send(User $user, string $purpose = EmailLoginCode::PURPOSE_LOGIN, ?Request $request = null): void
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($user, $purpose, $code, $request): void {
            EmailLoginCode::query()
                ->where('user_id', $user->getKey())
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            EmailLoginCode::create([
                'user_id' => $user->getKey(),
                'email' => $user->email,
                'purpose' => $purpose,
                'code' => EmailLoginCode::fingerprint($code, (string) $user->getKey()),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'expires_at' => now()->addMinutes($this->ttlMinutes()),
            ]);
        });

        $user->notify(new EmailCodeNotification($code, $this->ttlMinutes()));
    }

    /**
     * Check a code and spend it if it is right.
     *
     * Every wrong guess is counted on the row, and the row stops being usable
     * at the limit, so the next guess is refused even if it is right. The
     * claim is a conditional update, so the same code typed in two tabs at
     * once signs in only one of them.
     *
     * A right code proves the mailbox, so when the person's rule says so the
     * address is marked as verified on the way through.
     */
    public function verify(User $user, string $code, string $purpose = EmailLoginCode::PURPOSE_LOGIN): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        $row = EmailLoginCode::query()
            ->usable($this->maxAttempts())
            ->where('user_id', $user->getKey())
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if ($row === null) {
            return false;
        }

        if (! hash_equals($row->code, EmailLoginCode::fingerprint($code, (string) $user->getKey()))) {
            EmailLoginCode::query()->whereKey($row->getKey())->increment('attempts');

            return false;
        }

        $claimed = EmailLoginCode::query()
            ->whereKey($row->getKey())
            ->usable($this->maxAttempts())
            ->update(['consumed_at' => now()]);

        if ($claimed === 0) {
            return false;
        }

        if ($user->email_verified_at === null && Security::ruleFor($user)->skipEmailVerification) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        ActivityLogService::log(
            subject: $user,
            action: 'auth.email_code_used',
            newValues: ['purpose' => $purpose],
        );

        return true;
    }

    /**
     * Has this address asked for too many codes? A short cooldown between two
     * sends, so a double click is not two emails, and an hourly ceiling per
     * address and per IP, for the same reasons as the magic link.
     */
    public function tooManyRequests(string $email, ?Request $request = null): bool
    {
        $perHour = (int) config('base-tenant.passwordless.email_codes.max_per_hour', 5);

        return RateLimiter::tooManyAttempts($this->cooldownKey($email), 1)
            || RateLimiter::tooManyAttempts($this->emailKey($email), $perHour)
            || RateLimiter::tooManyAttempts($this->ipKey($request), $perHour * 4);
    }

    public function recordRequest(string $email, ?Request $request = null): void
    {
        if ($this->resendSeconds() > 0) {
            RateLimiter::hit($this->cooldownKey($email), $this->resendSeconds());
        }

        RateLimiter::hit($this->emailKey($email), 3600);
        RateLimiter::hit($this->ipKey($request), 3600);
    }

    public function secondsUntilRetry(string $email): int
    {
        return max(
            RateLimiter::availableIn($this->cooldownKey($email)),
            RateLimiter::tooManyAttempts($this->emailKey($email), (int) config('base-tenant.passwordless.email_codes.max_per_hour', 5))
                ? RateLimiter::availableIn($this->emailKey($email))
                : 0,
        );
    }

    /**
     * Drop old codes. They are a record of who asked to get in and when, worth
     * keeping only as long as that is useful.
     */
    public function prune(int $days = 7): int
    {
        return EmailLoginCode::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();
    }

    public function userFor(string $email): ?User
    {
        $model = config('base-tenant.models.user', User::class);

        return $model::query()->where('email', mb_strtolower(trim($email)))->first();
    }

    protected function cooldownKey(string $email): string
    {
        return 'base-tenant:email-code:cooldown:'.hash('sha256', mb_strtolower(trim($email)));
    }

    protected function emailKey(string $email): string
    {
        return 'base-tenant:email-code:email:'.hash('sha256', mb_strtolower(trim($email)));
    }

    protected function ipKey(?Request $request): string
    {
        return 'base-tenant:email-code:ip:'.($request?->ip() ?? 'unknown');
    }
}
