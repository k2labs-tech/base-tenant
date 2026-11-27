<?php

declare(strict_types=1);

namespace Base\Tenant\Facades;

use Base\Tenant\Models\Account;
use Base\Tenant\Models\User;
use Base\Tenant\Security\ResolvedSecurityRule;
use Base\Tenant\Security\SecurityPolicyManager;
use Base\Tenant\Security\SecurityPolicySettings;
use Base\Tenant\Security\SecurityRule;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\Facade;

/**
 * @method static SecurityPolicySettings for(Account|null $account = null)
 * @method static void forget(Account|null $account = null)
 * @method static bool enabled()
 * @method static bool requiresTwoFactor(Account|null $account = null)
 * @method static bool requiresTwoFactorFor(User $user, Account|null $account = null)
 * @method static ResolvedSecurityRule ruleFor(User $user, Account|null $account = null)
 * @method static array<int, SecurityRule> rules(Account|null $account = null)
 * @method static array<int, array<string, mixed>> normalizeRules(array<int, array<string, mixed>> $rules)
 * @method static void resolveUserTypeUsing(Closure $resolver)
 * @method static void resolveRuleAccountUsing(Closure $resolver)
 * @method static void registerUserTypes(array<string, string> $types)
 * @method static array<string, string> userTypes()
 * @method static string|null userTypeOf(User $user, Account|null $account = null)
 * @method static void startTwoFactorClockForCoveredUsers(Account $account)
 * @method static CarbonInterface twoFactorDeadlineFor(User $user, Account|null $account = null)
 * @method static bool twoFactorIsOverdue(User $user, Account|null $account = null)
 * @method static void startTwoFactorClock(Account $account)
 * @method static void startTwoFactorClockFor(User $user, Account $account)
 * @method static array<int, string> normalizeDomains(array<int, string> $domains)
 * @method static bool allowsEmail(string $email, Account|null $account = null)
 * @method static bool allowsIp(string $ip, Account|null $account = null)
 * @method static bool enforcesIp(Account|null $account = null)
 * @method static bool warnsOnIp(Account|null $account = null)
 * @method static int sessionTimeoutMinutes(Account|null $account = null)
 * @method static SecurityPolicySettings update(Account $account, array<string, mixed> $values)
 *
 * @see SecurityPolicyManager
 */
class Security extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SecurityPolicyManager::class;
    }
}
