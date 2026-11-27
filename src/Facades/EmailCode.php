<?php

declare(strict_types=1);

namespace Base\Tenant\Facades;

use Base\Tenant\Models\User;
use Base\Tenant\Passwordless\EmailCodeManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool enabled()
 * @method static int ttlMinutes()
 * @method static int maxAttempts()
 * @method static int resendSeconds()
 * @method static void request(string $email, Request|null $request = null)
 * @method static bool canSignInWithCode(User $user)
 * @method static void send(User $user, string $purpose = 'login', Request|null $request = null)
 * @method static bool verify(User $user, string $code, string $purpose = 'login')
 * @method static bool tooManyRequests(string $email, Request|null $request = null)
 * @method static void recordRequest(string $email, Request|null $request = null)
 * @method static int secondsUntilRetry(string $email)
 * @method static int prune(int $days = 7)
 * @method static User|null userFor(string $email)
 *
 * @see EmailCodeManager
 */
class EmailCode extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return EmailCodeManager::class;
    }
}
