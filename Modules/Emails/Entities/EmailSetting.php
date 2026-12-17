<?php

namespace Modules\Emails\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuración de correo del sistema (SMTP principal, cuenta de comprobantes,
 * retención e IMAP).
 *
 * Solo existe una fila. Las contraseñas se guardan cifradas con la clave de
 * la aplicación.
 */
class EmailSetting extends Model
{
    protected $table = 'emails_settings';

    protected $fillable = [
        'mailer',
        'host',
        'port',
        'encryption',
        'username',
        'password',
        'from_address',
        'from_name',
        'timeout',
        'payment_mailer',
        'payment_host',
        'payment_port',
        'payment_encryption',
        'payment_username',
        'payment_password',
        'payment_from_address',
        'payment_from_name',
        'payment_timeout',
        'retention_days',
        'imap_enabled',
        'imap_host',
        'imap_port',
        'imap_encryption',
        'imap_username',
        'imap_password',
        'imap_folder',
        'updated_by',
    ];

    protected $casts = [
        'password' => 'encrypted',
        'payment_password' => 'encrypted',
        'imap_password' => 'encrypted',
        'imap_enabled' => 'boolean',
        'port' => 'integer',
        'imap_port' => 'integer',
        'timeout' => 'integer',
        'payment_port' => 'integer',
        'payment_timeout' => 'integer',
        'retention_days' => 'integer',
    ];
}
