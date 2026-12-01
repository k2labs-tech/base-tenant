<?php

declare(strict_types=1);

namespace Base\Tenant\Menu;

/**
 * Which sidebar groups each person left expanded or collapsed.
 *
 * Every navigation renders the sidebar again on the server, so without this
 * every group comes back expanded on the next click. The browser stores the
 * last choice per group in a cookie and the server honours it while
 * rendering; reading it here, rather than later in JavaScript, keeps the
 * group from flickering.
 *
 * The cookie is not encrypted (see the service provider): the browser writes
 * it and it only says which groups are collapsed, nothing worth protecting.
 */
class SidebarGroups
{
    public const COOKIE = 'base_tenant_sidebar_groups';

    /** @var array<string, bool>|null */
    private ?array $stored = null;

    public function expanded(string $group, bool $default): bool
    {
        return $this->stored()[$group] ?? $default;
    }

    /** @return array<string, bool> */
    private function stored(): array
    {
        if ($this->stored !== null) {
            return $this->stored;
        }

        $value = json_decode((string) request()->cookie(self::COOKIE, ''), true);

        // It comes from the browser: anything that is not key → boolean is dropped.
        return $this->stored = is_array($value)
            ? array_filter($value, fn (mixed $expanded, mixed $group): bool => is_string($group) && is_bool($expanded), ARRAY_FILTER_USE_BOTH)
            : [];
    }
}
