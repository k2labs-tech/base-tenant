<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'email' => 'Correo electrónico',
    'failed' => 'Estas credenciales no coinciden con nuestros registros.',
    'password' => 'La contraseña proporcionada es incorrecta.',
    'throttle' => 'Demasiados intentos de inicio de sesión. Por favor intente de nuevo en :seconds segundos.',
    'unauthorized' => 'No estás autorizado para acceder a este recurso.',

    // Cambio Forzado de Contraseña
    'change_password' => 'Cambia tu contraseña',
    'change_password_required' => 'Por razones de seguridad, debes cambiar tu contraseña antes de continuar.',
    'password_change_required' => 'Cambio de contraseña requerido',
    'account_created_by_admin' => 'Tu cuenta fue creada por un administrador. Por favor crea tu propia contraseña segura.',
    'current_password' => 'Contraseña actual',
    'new_password' => 'Nueva contraseña',
    'confirm_new_password' => 'Confirmar nueva contraseña',
    'password_requirements' => 'Debe tener al menos 8 caracteres y ser diferente de la contraseña actual',
    'logout_instead' => 'Cerrar sesión',
    'current_password_incorrect' => 'La contraseña actual es incorrecta.',
    'password_changed' => 'Contraseña cambiada',
    'password_changed_success' => 'Tu contraseña ha sido actualizada exitosamente. Ahora puedes acceder a la aplicación.',

    // Autenticación de Dos Factores
    '2fa' => [
        'title' => 'Autenticación de dos factores',
        'status_enabled' => 'La autenticación de dos factores está actualmente habilitada.',
        'status_disabled' => 'La autenticación de dos factores está actualmente deshabilitada.',
        'enable' => 'Habilitar',
        'disable' => 'Deshabilitar',
        'setup_title' => 'Configurar autenticación de dos factores',
        'setup_step1' => 'Escanea el código QR a continuación con tu aplicación de autenticación:',
        'setup_step2' => 'Ingresa el código de 6 dígitos de tu aplicación de autenticación:',
        'manual_entry' => 'O ingresa este código manualmente:',
        'verification_code' => 'Código de verificación',
        'confirm_password' => 'Confirmar contraseña',
        'disable_confirmation_title' => 'Deshabilitar autenticación de dos factores',
        'disable_confirmation_description' => '¿Estás seguro de que quieres deshabilitar la autenticación de dos factores? Esto hará que tu cuenta sea menos segura.',
        'recovery_codes_title' => 'Códigos de recuperación',
        'recovery_codes_description' => 'Guarda estos códigos de recuperación en un lugar seguro. Pueden usarse para acceder a tu cuenta si pierdes acceso a tu dispositivo de autenticación.',
        'recovery_codes_warning' => 'Guárdalos ahora. Para volver a verlos te pediremos la contraseña.',
        'recovery_codes_password_title' => 'Confirma tu contraseña',
        'recovery_codes_password_description' => 'Por seguridad, introduce tu contraseña actual para continuar.',
        'recovery_codes_throttle' => 'Demasiados intentos. Vuelve a intentarlo en :seconds segundos.',
        'view_recovery_codes' => 'Ver códigos de recuperación',
        'regenerate_codes' => 'Regenerar códigos',
        'download_codes' => 'Descargar códigos',
        'codes_saved' => 'He guardado mis códigos',
        'verification_title' => 'Autenticación de dos factores',
        'verification_description' => 'Por favor ingresa el código de autenticación de tu aplicación para continuar.',
        'recovery_description' => 'Por favor ingresa uno de tus códigos de recuperación para continuar.',
        'recovery_code' => 'Código de recuperación',
        'use_recovery_code' => 'Usar código de recuperación',
        'use_authentication_code' => 'Usar código de autenticación',
        'verify' => 'Verificar',
        'back_to_login' => 'Volver al inicio de sesión',
        'invalid_code' => 'El código de verificación es inválido.',
        'enabled_title' => 'Autenticación de dos factores habilitada',
        'enabled_description' => 'Tu cuenta ahora está protegida con autenticación de dos factores.',
        'disabled_title' => 'Autenticación de dos factores deshabilitada',
        'disabled_description' => 'La autenticación de dos factores ha sido deshabilitada para tu cuenta.',
        'recovery_codes_regenerated' => 'Los códigos de recuperación se han regenerado exitosamente.',
        'invalid_recovery_code' => 'El código de recuperación es inválido.',
        'recovery_code_used' => 'Código de recuperación utilizado',
        'recovery_code_warning' => 'Ese código ya no se puede volver a usar. Regenera tus códigos de recuperación si te quedan pocos.',
    ],

];
