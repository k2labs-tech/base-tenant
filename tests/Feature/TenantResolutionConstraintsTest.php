<?php

declare(strict_types=1);

use Base\Tenant\Facades\Tenant;
use Base\Tenant\Tenancy\Resolvers\UserTenantResolver;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The account in context is resolved lazily, the first time anything asks for
 * it, and Spatie asks while Laravel eager loads a user's roles. Eager loading
 * builds relations with their constraints switched off, so a membership check
 * written as `$user->accounts()` there loses its `user_id` filter and matches
 * every account in the table: a user with no account got the first one, and a
 * session naming somebody else's account passed as a membership.
 */
test('a user with no account resolves none while relation constraints are off', function () {
    // Somebody else's account, with a member: the unconstrained join finds it.
    $foreign = $this->createAccount(['name' => 'Somebody else']);
    $this->createUser($foreign)->accounts()->syncWithoutDetaching([$foreign->getKey()]);

    $user = $this->createUser(null, null, ['account_id' => null]);
    $user->accounts()->detach();
    $user->forceFill(['account_id' => null, 'last_account_id' => null])->save();

    $this->actingAs($user);

    $resolved = Relation::noConstraints(fn () => app(UserTenantResolver::class)->resolve(request()));

    expect($resolved)->toBeNull();
});

test('membership is still checked while relation constraints are off', function () {
    $own = $this->createAccount();
    $foreign = $this->createAccount();
    $this->createUser($foreign)->accounts()->syncWithoutDetaching([$foreign->getKey()]);
    $user = $this->createUser($own);

    expect(Relation::noConstraints(fn () => $user->belongsToAccount($foreign)))->toBeFalse()
        ->and(Relation::noConstraints(fn () => $user->belongsToAccount($own)))->toBeTrue();
});

test('a session naming a foreign account is discarded when resolved during eager loading', function () {
    $own = $this->createAccount();
    $foreign = $this->createAccount();
    $this->createUser($foreign)->accounts()->syncWithoutDetaching([$foreign->getKey()]);
    $user = $this->createUser($own);

    $this->actingAs($user);
    $this->startSession();
    session(['current_account_id' => $foreign->getKey()]);
    Tenant::clear();

    expect(Relation::noConstraints(fn () => Tenant::currentId()))->toBe($own->getKey());
});
