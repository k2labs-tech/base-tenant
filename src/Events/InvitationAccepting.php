<?php

declare(strict_types=1);

namespace Base\Tenant\Events;

use Base\Tenant\Models\User;
use Base\Tenant\Models\UserInvite;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An invitation is about to be accepted, before anything is written.
 *
 * The package checks only that the invitation is the person's and that the
 * account still allows their address. A product with rules of its own (a
 * plan that holds so many people, say) listens for this and throws an
 * `InvitationException` with the reason to stop it: the person is told why
 * and nothing changes. `$user` is null while a newcomer is still filling the
 * registration form, so a refusal arrives before the account is created.
 */
class InvitationAccepting
{
    use Dispatchable;

    public function __construct(
        public readonly UserInvite $invite,
        public readonly ?User $user = null,
    ) {}
}
