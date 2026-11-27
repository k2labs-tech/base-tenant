<?php

declare(strict_types=1);

return [

    'title' => 'Sign in without a password',
    'subtitle' => 'We will email you a link that signs you in.',
    'send' => 'Email me a link',
    'use_password' => 'Sign in with a password instead',
    'back_to_login' => 'Back to sign in',
    'link_option' => 'Email me a sign-in link',
    'or' => 'or',

    'sent_title' => 'Check your inbox',
    'sent_body' => 'If that address belongs to an account, a sign-in link is on its way. It works once and expires in :minutes minutes.',

    'confirm_title' => 'Almost there',
    'confirm_body' => 'Press the button to finish signing in. The link works once.',
    'confirm_action' => 'Sign me in',

    'link_invalid_title' => 'This link no longer works',
    'link_invalid' => 'That link has already been used or has expired. Ask for a new one.',
    'request_another' => 'Email me a new link',
    'throttled' => 'Too many links requested. Try again in :seconds seconds.',

    'mail' => [
        'subject' => 'Your sign-in link for :app',
        'greeting' => 'Hello',
        'line' => 'Use the button below to sign in. It works once.',
        'action' => 'Sign in',
        'expiry' => 'The link expires in :minutes minutes.',
        'ignore' => 'If you did not ask for this, you can ignore this email — nothing has changed.',
    ],

    'console' => [
        'pruned' => 'Deleted :count sign-in links older than :days days.',
        'pruned_codes' => 'Deleted :count sign-in codes older than :days days.',
    ],

    'email_code' => [
        'option' => 'Email me a sign-in code',
        'title' => 'Sign in with a code',
        'subtitle' => 'We will email you a six-digit code to sign in.',
        'send' => 'Email me a code',
        'sent_body' => 'If that address can sign in with a code, it is on its way. It expires in :minutes minutes.',
        'code' => 'Code',
        'verify' => 'Sign in',
        'resend' => 'Send me another code',
        'change_email' => 'Change',
        'invalid' => 'That code is not valid, has expired or has been used too many times. Ask for a new one.',
        'throttled' => 'Too many codes requested. Try again in :seconds seconds.',
        'use_code' => 'This account signs in with a code sent by email.',
        'second_factor_description' => 'We have emailed you a six-digit code. Enter it to continue.',
        'send_by_email' => 'Email me a code instead',
        'sent_again' => 'We have sent you a new code.',

        'mail' => [
            'subject' => ':code is your sign-in code for :app',
            'greeting' => 'Hello',
            'line' => 'Use this code to sign in:',
            'expiry' => 'It expires in :minutes minutes and works once.',
            'ignore' => 'If you did not ask for this, you can ignore this email — nothing has changed.',
        ],
    ],

];
