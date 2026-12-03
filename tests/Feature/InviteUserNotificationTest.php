<?php

declare(strict_types=1);

use Base\Tenant\Models\UserInvite;
use Base\Tenant\Notifications\InviteUserNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Str;

test('the invitation email subject names the account', function () {
    $account = $this->createAccount(['name' => 'Acme']);

    $invite = UserInvite::create([
        'email' => 'ana@example.test',
        'account_id' => $account->getKey(),
        'token' => Str::random(64),
        'expires_at' => now()->addWeek(),
    ]);

    $mail = (new InviteUserNotification($invite, 'Bruno', 'Acme'))->toMail(new AnonymousNotifiable);

    expect($mail->subject)
        ->toBe(__('base-tenant::invitations.email_subject', ['account' => 'Acme']))
        ->not->toContain(':account');
});
