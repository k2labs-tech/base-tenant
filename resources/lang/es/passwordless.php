<?php

declare(strict_types=1);

return [

    'title' => 'Entrar sin contraseña',
    'subtitle' => 'Te enviamos por email un enlace que te deja dentro.',
    'send' => 'Enviarme un enlace',
    'use_password' => 'Entrar con contraseña',
    'back_to_login' => 'Volver a entrar',
    'link_option' => 'Enviarme un enlace de acceso',
    'or' => 'o',

    'sent_title' => 'Mira tu correo',
    'sent_body' => 'Si esa dirección pertenece a una cuenta, el enlace ya va de camino. Sirve una sola vez y caduca en :minutes minutos.',

    'confirm_title' => 'Ya casi',
    'confirm_body' => 'Pulsa el botón para terminar de entrar. El enlace sirve una sola vez.',
    'confirm_action' => 'Entrar',

    'link_invalid_title' => 'Este enlace ya no sirve',
    'link_invalid' => 'Ese enlace ya se ha usado o ha caducado. Pide otro.',
    'request_another' => 'Enviarme un enlace nuevo',
    'throttled' => 'Demasiados enlaces pedidos. Inténtalo de nuevo en :seconds segundos.',

    'mail' => [
        'subject' => 'Tu enlace de acceso a :app',
        'greeting' => 'Hola',
        'line' => 'Usa el botón de abajo para entrar. Sirve una sola vez.',
        'action' => 'Entrar',
        'expiry' => 'El enlace caduca en :minutes minutos.',
        'ignore' => 'Si no lo has pedido tú, puedes ignorar este correo: no ha cambiado nada.',
    ],

    'console' => [
        'pruned' => 'Eliminados :count enlaces de acceso con más de :days días.',
        'pruned_codes' => 'Eliminados :count códigos de acceso con más de :days días.',
    ],

    'email_code' => [
        'option' => 'Enviarme un código de acceso',
        'title' => 'Entrar con un código',
        'subtitle' => 'Te enviamos por email un código de seis cifras para entrar.',
        'send' => 'Enviarme un código',
        'sent_body' => 'Si esa dirección puede entrar con código, ya va de camino. Caduca en :minutes minutos.',
        'code' => 'Código',
        'verify' => 'Entrar',
        'resend' => 'Enviarme otro código',
        'change_email' => 'Cambiar',
        'invalid' => 'El código no es válido, ha caducado o se ha probado demasiadas veces. Pide uno nuevo.',
        'throttled' => 'Demasiados códigos pedidos. Inténtalo de nuevo en :seconds segundos.',
        'use_code' => 'Esta cuenta entra con un código enviado por email.',
        'second_factor_description' => 'Te hemos enviado por email un código de seis cifras. Escríbelo para continuar.',
        'send_by_email' => 'Enviarme un código por email',
        'sent_again' => 'Te hemos enviado un código nuevo.',

        'mail' => [
            'subject' => ':code es tu código de acceso a :app',
            'greeting' => 'Hola',
            'line' => 'Usa este código para entrar:',
            'expiry' => 'Caduca en :minutes minutos y sirve una sola vez.',
            'ignore' => 'Si no lo has pedido tú, puedes ignorar este correo: no ha cambiado nada.',
        ],
    ],

];
