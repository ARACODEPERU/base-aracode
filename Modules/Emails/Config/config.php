<?php

return [
    'name' => 'Emails',

    // Retención por defecto del registro de correos enviados (3 meses).
    'retention_days' => (int) env('EMAILS_RETENTION_DAYS', 90),

    // Valores de respaldo de IMAP; la configuración real se guarda en la
    // pantalla del módulo (tabla emails_settings).
    'imap' => [
        'host' => env('IMAP_HOST'),
        'port' => (int) env('IMAP_PORT', 993),
        'encryption' => env('IMAP_ENCRYPTION', 'ssl'),
        'username' => env('IMAP_USERNAME'),
        'password' => env('IMAP_PASSWORD'),
        'folder' => env('IMAP_FOLDER', 'INBOX'),
    ],

    // Máximo de correos de prueba de plantillas por hora y por usuario.
    'max_tests_per_hour' => 10,
];
