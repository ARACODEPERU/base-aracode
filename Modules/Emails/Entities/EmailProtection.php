<?php

namespace Modules\Emails\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Regla que impide borrar correos del registro.
 *
 * Tipos:
 * - email: una dirección exacta (remitente o destinatario).
 * - domain: un dominio (por ejemplo gmail.com o la empresa del cliente).
 * - provider: el servidor o mailer de envío (por ejemplo smtp.gmail.com).
 */
class EmailProtection extends Model
{
    protected $table = 'emails_protections';

    protected $fillable = [
        'type',
        'value',
        'note',
        'created_by',
    ];

    public const TYPES = ['email', 'domain', 'provider'];

    /**
     * Indica si un correo coincide con alguna regla de protección.
     */
    public static function matchesLog(EmailLog $log, ?iterable $rules = null): ?string
    {
        $rules = $rules ?? self::query()->get();

        $addresses = $log->allRecipients();

        if ($log->from_address) {
            $addresses[] = strtolower(trim((string) $log->from_address));
        }

        $domains = [];

        foreach ($addresses as $address) {
            $at = strrpos($address, '@');

            if ($at !== false) {
                $domains[] = substr($address, $at + 1);
            }
        }

        $provider = strtolower((string) $log->provider);
        $mailer = strtolower((string) $log->mailer);

        foreach ($rules as $rule) {
            $value = strtolower(trim((string) $rule->value));

            if ($value === '') {
                continue;
            }

            if ($rule->type === 'email' && in_array($value, $addresses, true)) {
                return 'Protegido por correo: ' . $value;
            }

            if ($rule->type === 'domain' && in_array($value, $domains, true)) {
                return 'Protegido por dominio: ' . $value;
            }

            if ($rule->type === 'provider' && ($provider === $value || $mailer === $value)) {
                return 'Protegido por proveedor: ' . $value;
            }
        }

        return null;
    }
}
