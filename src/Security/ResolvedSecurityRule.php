<?php

declare(strict_types=1);

namespace Base\Tenant\Security;

/**
 * The sign-in rule that applies to one person, every field decided.
 *
 * Built by `SecurityPolicyManager::ruleFor()` by laying the matching rules
 * over each other, least specific first: account, user type, role, user.
 */
final class ResolvedSecurityRule
{
    /**
     * @param  array<int, string>  $allowedMethods
     * @param  array<int, string>  $appliedScopes  Which rules contributed, least specific first.
     */
    public function __construct(
        public readonly string $loginMethod,
        public readonly bool $secondFactorRequired,
        public readonly array $allowedMethods,
        public readonly int $graceHours,
        public readonly bool $skipEmailVerification,
        public readonly array $appliedScopes = [],
    ) {}

    public function signsInWithEmailCode(): bool
    {
        return $this->loginMethod === SecurityRule::LOGIN_EMAIL_CODE;
    }

    public function allows(string $method): bool
    {
        return in_array($method, $this->allowedMethods, true);
    }

    /**
     * The mailbox is always there, so a rule that accepts an email code as the
     * second factor can always be met without setting anything up first.
     */
    public function acceptsEmailCodeAsSecondFactor(): bool
    {
        return $this->secondFactorRequired && $this->allows(SecurityRule::METHOD_EMAIL_CODE);
    }

    /**
     * @return array{
     *     login_method: string,
     *     second_factor_required: bool,
     *     allowed_methods: array<int, string>,
     *     grace_hours: int,
     *     skip_email_verification: bool,
     *     applied_scopes: array<int, string>
     * }
     */
    public function toArray(): array
    {
        return [
            'login_method' => $this->loginMethod,
            'second_factor_required' => $this->secondFactorRequired,
            'allowed_methods' => $this->allowedMethods,
            'grace_hours' => $this->graceHours,
            'skip_email_verification' => $this->skipEmailVerification,
            'applied_scopes' => $this->appliedScopes,
        ];
    }
}
