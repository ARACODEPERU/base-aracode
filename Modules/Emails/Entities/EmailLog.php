<?php

namespace Modules\Emails\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de un correo enviado por el sistema.
 *
 * Guarda destinatarios, asunto, HTML, texto y metadatos de adjuntos. Nunca
 * guarda el contenido de los adjuntos para no llenar la base de datos.
 */
class EmailLog extends Model
{
    protected $table = 'emails_logs';

    protected $fillable = [
        'message_id',
        'mailer',
        'provider',
        'from_address',
        'from_name',
        'to_emails',
        'cc_emails',
        'bcc_emails',
        'subject',
        'body_html',
        'body_text',
        'attachments',
        'status',
        'error',
        'mailable',
        'is_protected',
        'protection_reason',
        'sent_at',
    ];

    protected $casts = [
        'to_emails' => 'array',
        'cc_emails' => 'array',
        'bcc_emails' => 'array',
        'attachments' => 'array',
        'is_protected' => 'boolean',
        'sent_at' => 'datetime',
    ];

    public static function tableExists(): bool
    {
        return Schema::hasTable('emails_logs');
    }

    /** Todas las direcciones del correo (para, cc y bcc). */
    public function allRecipients(): array
    {
        $addresses = [];

        foreach ([$this->to_emails, $this->cc_emails, $this->bcc_emails] as $list) {
            foreach ((array) $list as $entry) {
                $address = is_array($entry) ? ($entry['address'] ?? '') : (string) $entry;

                if ($address !== '') {
                    $addresses[] = strtolower(trim($address));
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
