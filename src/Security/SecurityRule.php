<?php

declare(strict_types=1);

namespace Base\Tenant\Security;

use InvalidArgumentException;

/**
 * One sign-in rule for a slice of an account: everybody, a type of user, the
 * holders of a role, or one person.
 *
 * Every field but the scope is optional. A field left null inherits from the
 * less specific rule beneath it, so a rule only says what it changes: "guests
 * sign in with an email code" does not have to restate the grace period.
 */
final class SecurityRule
{
    public const SCOPE_ACCOUNT = 'account';

    public const SCOPE_USER_TYPE = 'user_type';

    public const SCOPE_ROLE = 'role';

    public const SCOPE_USER = 'user';

    public const LOGIN_PASSWORD = 'password';

    public const LOGIN_EMAIL_CODE = 'email_code';

    public const METHOD_TOTP = 'totp';

    public const METHOD_EMAIL_CODE = 'email_code';

    /**
     * @param  array<int, string>|null  $allowedMethods  Second factors accepted.
     */
    public function __construct(
        public readonly string $scope,
        public readonly ?string $target = null,
        public readonly ?string $loginMethod = null,
        public readonly ?bool $secondFactorRequired = null,
        public readonly ?array $allowedMethods = null,
        public readonly ?int $graceDays = null,
        public readonly ?bool $skipEmailVerification = null,
    ) {
        if (! in_array($scope, self::scopes(), true)) {
            throw new InvalidArgumentException("Unknown security rule scope [{$scope}].");
        }

        if ($scope !== self::SCOPE_ACCOUNT && ($target === null || $target === '')) {
            throw new InvalidArgumentException("A [{$scope}] security rule needs a target.");
        }

        if ($loginMethod !== null && ! in_array($loginMethod, self::loginMethods(), true)) {
            throw new InvalidArgumentException("Unknown login method [{$loginMethod}].");
        }

        foreach ($allowedMethods ?? [] as $method) {
            if (! in_array($method, self::secondFactorMethods(), true)) {
                throw new InvalidArgumentException("Unknown second factor method [{$method}].");
            }
        }

        if ($graceDays !== null && $graceDays < 0) {
            throw new InvalidArgumentException('The grace period cannot be negative.');
        }
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function fromArray(array $rule): self
    {
        $methods = $rule['allowed_methods'] ?? null;

        return new self(
            scope: (string) ($rule['scope'] ?? ''),
            target: self::nullableString($rule['target'] ?? null),
            loginMethod: self::nullableString($rule['login_method'] ?? null),
            secondFactorRequired: self::nullableBool($rule['second_factor_required'] ?? null),
            allowedMethods: is_array($methods) ? array_values(array_unique(array_map('strval', $methods))) : null,
            graceDays: self::nullableInt($rule['grace_days'] ?? null),
            skipEmailVerification: self::nullableBool($rule['skip_email_verification'] ?? null),
        );
    }

    /**
     * @return array{
     *     scope: string,
     *     target: string|null,
     *     login_method: string|null,
     *     second_factor_required: bool|null,
     *     allowed_methods: array<int, string>|null,
     *     grace_days: int|null,
     *     skip_email_verification: bool|null
     * }
     */
    public function toArray(): array
    {
        return [
            'scope' => $this->scope,
            'target' => $this->target,
            'login_method' => $this->loginMethod,
            'second_factor_required' => $this->secondFactorRequired,
            'allowed_methods' => $this->allowedMethods,
            'grace_days' => $this->graceDays,
            'skip_email_verification' => $this->skipEmailVerification,
        ];
    }

    /** Two rules with the same identity replace each other rather than stack. */
    public function identity(): string
    {
        return $this->scope.':'.($this->target ?? '');
    }

    /** @return array<int, string> */
    public static function scopes(): array
    {
        return [self::SCOPE_ACCOUNT, self::SCOPE_USER_TYPE, self::SCOPE_ROLE, self::SCOPE_USER];
    }

    /** @return array<int, string> */
    public static function loginMethods(): array
    {
        return [self::LOGIN_PASSWORD, self::LOGIN_EMAIL_CODE];
    }

    /** @return array<int, string> */
    public static function secondFactorMethods(): array
    {
        return [self::METHOD_TOTP, self::METHOD_EMAIL_CODE];
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private static function nullableBool(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
