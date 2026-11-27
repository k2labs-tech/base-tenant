<?php

declare(strict_types=1);

return [

    'title' => 'Seguridad',
    'description' => 'Las reglas que se aplican a todo el mundo en esta cuenta.',
    'saved' => 'Política de seguridad guardada.',

    'two_factor' => [
        'title' => 'Doble factor',
        'description' => 'Exigir un segundo factor a todos los miembros de la cuenta.',
        'require' => 'Exigir doble factor',
        'grace_hours' => 'Periodo de gracia (horas)',
        'grace_hint' => 'Cuánto tiempo tienen los miembros para configurarlo antes de que se les obligue.',
        'affected' => '{1} :count miembro todavía no tiene segundo factor y se le pedirá que lo configure.|[2,*] :count miembros todavía no tienen segundo factor y se les pedirá que lo configuren.',
    ],

    'email_domains' => [
        'title' => 'Dominios de email permitidos',
        'description' => 'Limita a quién se puede invitar a esta cuenta.',
        'label' => 'Dominios',
        'hint' => 'Uno por línea. Vacío permite cualquier dirección.',
    ],

    'ip' => [
        'title' => 'Lista blanca de IP',
        'description' => 'Limita desde dónde se puede acceder a esta cuenta.',
        'mode' => 'Modo',
        'modes' => [
            'off' => 'Desactivada',
            'off_hint' => 'Se permite cualquier dirección.',
            'warn' => 'Sólo avisar',
            'warn_hint' => 'Registra lo que se bloquearía, sin bloquear nada. Empieza por aquí.',
            'enforce' => 'Bloquear',
            'enforce_hint' => 'Rechaza las peticiones que vengan de fuera de la lista.',
        ],
        'label' => 'Direcciones permitidas',
        'hint' => 'Una por línea. Direcciones sueltas o rangos CIDR.',
        'your_address' => 'Esta petición viene de :ip.',
        'add_mine' => 'Añadirla',
    ],

    'session' => [
        'title' => 'Sesiones',
        'description' => 'Cuánto tiempo sigue abierta una sesión inactiva.',
        'timeout' => 'Inactividad máxima (minutos)',
        'timeout_hint' => '0 deja el valor por defecto de la instalación.',
    ],

    'rules' => [
        'title' => 'Reglas de acceso',
        'description' => 'Cómo entra un tipo de usuario, quien tiene un rol o una persona concreta. Gana la regla más concreta: persona, luego rol, luego tipo de usuario y luego la cuenta. Lo que se deja en "heredar" sigue la regla de debajo.',
        'add' => 'Añadir regla',
        'remove' => 'Quitar',
        'empty' => 'Sin reglas: todo el mundo entra con contraseña y el doble factor de arriba vale para todos.',
        'scope' => 'Se aplica a',
        'scopes' => [
            'account' => 'Todos los de la cuenta',
            'user_type' => 'Un tipo de usuario',
            'role' => 'Un rol',
            'user' => 'Una persona',
        ],
        'target' => 'Cuál',
        'user_email' => 'Email',
        'login_method' => 'Entra con',
        'login_methods' => [
            'password' => 'Contraseña',
            'email_code' => 'Código por email',
        ],
        'second_factor' => 'Segundo factor',
        'required' => 'Obligatorio',
        'not_required' => 'No obligatorio',
        'allowed_methods' => 'Segundos factores aceptados',
        'methods' => [
            'totp' => 'App de autenticación',
            'email_code' => 'Código por email',
        ],
        'grace_days' => 'Periodo de gracia (días)',
        'skip_email_verification' => 'El código verifica el email',
        'skip_email_verification_hint' => 'Entrar con un código válido marca la dirección como verificada, sin correo de verificación aparte.',
        'inherit' => 'Heredar',
        'yes' => 'Sí',
        'no' => 'No',
        'errors' => [
            'invalid' => 'A esta regla le falta a quién se aplica.',
            'unknown_user' => 'Nadie de esta cuenta tiene la dirección :email.',
        ],
    ],

    'two_factor_required' => 'Esta cuenta exige doble factor. Configúralo para continuar.',
    'ip_blocked' => 'No se puede acceder a esta cuenta desde :ip.',
    'ip_warn_logged' => 'Una petición desde :ip se habría bloqueado por la lista blanca de IP.',
    'session_expired' => 'Tu sesión ha terminado por inactividad.',
    'email_domain_not_allowed' => 'Esta cuenta sólo acepta direcciones de: :domains.',

    'errors' => [
        'invalid_entries' => 'No son direcciones ni rangos válidos: :entries',
        'would_lock_you_out' => 'Bloquear con esta lista te dejaría fuera: tu dirección (:ip) no está en ella. Añádela primero.',
    ],

];
