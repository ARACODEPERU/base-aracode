<?php

namespace Modules\Emails\Support;

use Illuminate\Support\Facades\Schema;
use Modules\Emails\Entities\EmailSetting;
use Throwable;

/**
 * Lee y aplica la configuración de correo e IMAP del módulo.
 *
 * Si la tabla aún no existe o no hay fila guardada, se usan los valores del
 * .env (config/mail.php y config/emails.php) sin cambiar nada.
 */
class EmailConfigurator
{
    public static function row(): ?EmailSetting
    {
        try {
            if (! Schema::hasTable('emails_settings')) {
                return null;
            }

            return EmailSetting::query()->first();
        } catch (Throwable $exception) {
            return null;
        }
    }

    /**
     * Valores actuales del .env / configuración de Laravel.
     *
     * @return array<string, mixed>
     */
    public static function envDefaults(): array
    {
        $clean = static fn ($value) => ($value === 'null' || $value === null) ? '' : trim((string) $value);

        return [
            'mailer' => $clean(config('mail.default')) ?: 'smtp',
            'host' => $clean(config('mail.mailers.smtp.host')),
            'port' => (int) (config('mail.mailers.smtp.port') ?: 587),
            'encryption' => $clean(config('mail.mailers.smtp.encryption')),
            'username' => $clean(config('mail.mailers.smtp.username')),
            'from_address' => $clean(config('mail.from.address')),
            'from_name' => $clean(config('mail.from.name')),
            'timeout' => (int) (config('mail.mailers.smtp.timeout') ?: 15),
            'payment_mailer' => '',
            'payment_host' => '',
            'payment_port' => 587,
            'payment_encryption' => '',
            'payment_username' => '',
            'payment_from_address' => '',
            'payment_from_name' => '',
            'payment_timeout' => 15,
            'retention_days' => (int) (config('emails.retention_days') ?: 90),
            'imap_enabled' => (bool) config('emails.imap.host'),
            'imap_host' => $clean(config('emails.imap.host')),
            'imap_port' => (int) (config('emails.imap.port') ?: 993),
            'imap_encryption' => $clean(config('emails.imap.encryption')) ?: 'ssl',
            'imap_username' => $clean(config('emails.imap.username')),
            'imap_folder' => $clean(config('emails.imap.folder')) ?: 'INBOX',
        ];
    }

    /**
     * Configuración efectiva para la pantalla (sin exponer contraseñas).
     *
     * @return array<string, mixed>
     */
    public static function effective(): array
    {
        $defaults = self::envDefaults();
        $row = self::row();

        if (! $row) {
            $envPassword = trim((string) config('mail.mailers.smtp.password'));
            $envImapPassword = trim((string) config('emails.imap.password'));
            $defaults['password_set'] = self::envDefaults()['host'] !== '' && $envPassword !== '' && $envPassword !== 'null';
            $defaults['payment_password_set'] = false;
            $defaults['payment_configured'] = false;
            $defaults['imap_password_set'] = $envImapPassword !== '' && $envImapPassword !== 'null';

            return $defaults;
        }

        $password = self::decrypt($row, 'password');
        $paymentPassword = self::decrypt($row, 'payment_password');
        $imapPassword = self::decrypt($row, 'imap_password');
        $paymentHost = trim((string) ($row->payment_host ?? ''));

        return [
            'mailer' => $row->mailer ?: $defaults['mailer'],
            'host' => $row->host ?: $defaults['host'],
            'port' => $row->port ?: $defaults['port'],
            'encryption' => $row->encryption ?? $defaults['encryption'],
            'username' => $row->username ?: $defaults['username'],
            'from_address' => $row->from_address ?: $defaults['from_address'],
            'from_name' => $row->from_name ?: $defaults['from_name'],
            'timeout' => $row->timeout ?: $defaults['timeout'],
            'payment_mailer' => self::paymentMailerName($row),
            'payment_host' => $paymentHost,
            'payment_port' => (int) ($row->payment_port ?: $defaults['payment_port']),
            'payment_encryption' => (string) ($row->payment_encryption ?? ''),
            'payment_username' => trim((string) ($row->payment_username ?? '')),
            'payment_from_address' => trim((string) ($row->payment_from_address ?? '')),
            'payment_from_name' => trim((string) ($row->payment_from_name ?? '')),
            'payment_timeout' => (int) ($row->payment_timeout ?: $defaults['payment_timeout']),
            'payment_password_set' => $paymentPassword !== '' && $paymentPassword !== null,
            'payment_configured' => self::paymentConfigured($row),
            'retention_days' => $row->retention_days ?: $defaults['retention_days'],
            'imap_enabled' => (bool) $row->imap_enabled,
            'imap_host' => $row->imap_host ?: $defaults['imap_host'],
            'imap_port' => $row->imap_port ?: $defaults['imap_port'],
            'imap_encryption' => $row->imap_encryption ?: $defaults['imap_encryption'],
            'imap_username' => $row->imap_username ?: $defaults['imap_username'],
            'imap_folder' => $row->imap_folder ?: $defaults['imap_folder'],
            'password_set' => ($password !== '' && $password !== null) || self::envPasswordSet(),
            'imap_password_set' => ($imapPassword !== '' && $imapPassword !== null) || self::envImapPasswordSet(),
        ];
    }

    /**
     * Aplica la configuración guardada en la base al runtime de Laravel.
     * Se ejecuta al arrancar el provider, así también aplica en los workers.
     */
    public static function applyMailConfig(): void
    {
        try {
            $row = self::row();
            $defaults = self::envDefaults();

            if ($row) {
                $mailer = $row->mailer ?: $defaults['mailer'];

                config([
                    'mail.default' => $mailer,
                ]);

                if ($mailer === 'smtp') {
                    $rowPassword = self::decrypt($row, 'password');
                    $envPassword = config('mail.mailers.smtp.password');
                    $password = ($rowPassword !== null && $rowPassword !== '')
                        ? $rowPassword
                        : (($envPassword !== 'null') ? $envPassword : null);

                    config([
                        'mail.mailers.smtp.host' => $row->host ?: $defaults['host'],
                        'mail.mailers.smtp.port' => (int) ($row->port ?: $defaults['port']),
                        'mail.mailers.smtp.encryption' => $row->encryption !== null ? $row->encryption : $defaults['encryption'],
                        'mail.mailers.smtp.username' => $row->username ?: $defaults['username'],
                        'mail.mailers.smtp.password' => $password,
                        'mail.mailers.smtp.timeout' => (int) ($row->timeout ?: $defaults['timeout']),
                    ]);
                }

                if ($row->from_address || $row->from_name) {
                    config([
                        'mail.from.address' => $row->from_address ?: $defaults['from_address'],
                        'mail.from.name' => $row->from_name ?: $defaults['from_name'],
                    ]);
                }
            }

            // Cuenta propia para comprobantes de pago. Si el mailer está vacío
            // (o es SMTP sin servidor), los comprobantes usan la cuenta principal.
            $paymentMailer = self::paymentMailerName($row);
            $paymentConfigured = self::paymentConfigured($row);

            if ($row && $paymentConfigured) {
                if ($paymentMailer === 'smtp') {
                    $paymentPassword = self::decrypt($row, 'payment_password');
                    $paymentConfig = [
                        'transport' => 'smtp',
                        'host' => trim((string) $row->payment_host),
                        'port' => (int) ($row->payment_port ?: 587),
                        'encryption' => $row->payment_encryption !== null ? trim((string) $row->payment_encryption) : '',
                        'username' => trim((string) ($row->payment_username ?? '')),
                        'password' => ($paymentPassword !== null && $paymentPassword !== '') ? $paymentPassword : null,
                        'timeout' => (int) ($row->payment_timeout ?: (config('mail.mailers.smtp.timeout') ?: 15)),
                        'local_domain' => config('mail.mailers.smtp.local_domain'),
                    ];
                } else {
                    // Sendmail o log usan la configuración base de Laravel para ese mailer.
                    $paymentConfig = config('mail.mailers.' . $paymentMailer);

                    if (! is_array($paymentConfig)) {
                        $paymentConfig = (array) config('mail.mailers.smtp', []);
                    }
                }

                config([
                    'mail.mailers.comprobantes' => $paymentConfig,
                    'emails.payment_mail.configured' => true,
                    'emails.payment_mail.from_address' => trim((string) ($row->payment_from_address ?? '')) ?: null,
                    'emails.payment_mail.from_name' => trim((string) ($row->payment_from_name ?? '')) ?: null,
                ]);
            } else {
                $defaultMailer = (string) (config('mail.default') ?: 'smtp');
                $baseConfig = config('mail.mailers.' . $defaultMailer);

                if (! is_array($baseConfig)) {
                    $baseConfig = (array) config('mail.mailers.smtp', []);
                }

                config([
                    'mail.mailers.comprobantes' => $baseConfig,
                    'emails.payment_mail.configured' => false,
                    'emails.payment_mail.from_address' => null,
                    'emails.payment_mail.from_name' => null,
                ]);
            }
        } catch (Throwable $exception) {
            // Nunca tumbar el arranque de la app por una configuración corrupta.
        }
    }

    public static function retentionDays(): int
    {
        $row = self::row();

        if ($row && (int) $row->retention_days > 0) {
            return (int) $row->retention_days;
        }

        return max(1, (int) config('emails.retention_days', 90));
    }

    /**
     * Configuración IMAP lista para conectar, o null si no está configurado.
     *
     * @return array{host: string, port: int, encryption: string, username: string, password: string, folder: string}|null
     */
    public static function imapConfig(): ?array
    {
        $row = self::row();
        $defaults = self::envDefaults();

        if ($row) {
            if (! $row->imap_enabled) {
                return null;
            }

            $host = trim((string) ($row->imap_host ?: $defaults['imap_host']));
            $username = trim((string) ($row->imap_username ?: $defaults['imap_username']));
            $password = self::decrypt($row, 'imap_password');
            $password = ($password !== null && $password !== '')
                ? $password
                : (string) config('emails.imap.password');

            if ($host === '' || $username === '' || $password === '') {
                return null;
            }

            return [
                'host' => $host,
                'port' => (int) ($row->imap_port ?: $defaults['imap_port']),
                'encryption' => strtolower(trim((string) ($row->imap_encryption ?: $defaults['imap_encryption']))) ?: 'ssl',
                'username' => $username,
                'password' => $password,
                'folder' => trim((string) ($row->imap_folder ?: 'INBOX')) ?: 'INBOX',
            ];
        }

        $host = trim((string) $defaults['imap_host']);
        $username = trim((string) $defaults['imap_username']);
        $password = (string) config('emails.imap.password');

        if ($host === '' || $username === '' || $password === '') {
            return null;
        }

        return [
            'host' => $host,
            'port' => (int) $defaults['imap_port'],
            'encryption' => $defaults['imap_encryption'] ?: 'ssl',
            'username' => $username,
            'password' => $password,
            'folder' => $defaults['imap_folder'] ?: 'INBOX',
        ];
    }

    /**
     * Guarda la configuración. Las contraseñas vacías conservan la anterior.
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(array $data, ?int $userId = null): EmailSetting
    {
        $row = EmailSetting::query()->first() ?? new EmailSetting();

        $fillable = [
            'mailer', 'host', 'port', 'encryption', 'username',
            'from_address', 'from_name', 'timeout',
            'payment_mailer', 'payment_host', 'payment_port', 'payment_encryption', 'payment_username',
            'payment_from_address', 'payment_from_name', 'payment_timeout',
            'retention_days',
            'imap_enabled', 'imap_host', 'imap_port', 'imap_encryption',
            'imap_username', 'imap_folder',
        ];

        foreach ($fillable as $field) {
            if (array_key_exists($field, $data)) {
                $row->{$field} = $data[$field];
            }
        }

        if (array_key_exists('password', $data) && $data['password'] !== null && $data['password'] !== '') {
            $row->password = $data['password'];
        }

        if (array_key_exists('payment_password', $data) && $data['payment_password'] !== null && $data['payment_password'] !== '') {
            $row->payment_password = $data['payment_password'];
        }

        if (array_key_exists('imap_password', $data) && $data['imap_password'] !== null && $data['imap_password'] !== '') {
            $row->imap_password = $data['imap_password'];
        }

        if (array_key_exists('clear_password', $data) && $data['clear_password']) {
            $row->password = null;
        }

        if (array_key_exists('clear_payment_password', $data) && $data['clear_payment_password']) {
            $row->payment_password = null;
        }

        if (array_key_exists('clear_imap_password', $data) && $data['clear_imap_password']) {
            $row->imap_password = null;
        }

        $row->updated_by = $userId;
        $row->save();

        self::applyMailConfig();

        return $row;
    }

    /**
     * Mailer efectivo de la cuenta de comprobantes. Las filas antiguas con
     * servidor pero sin mailer guardado se tratan como SMTP.
     */
    private static function paymentMailerName(?EmailSetting $row): string
    {
        if (! $row) {
            return '';
        }

        $mailer = trim((string) ($row->payment_mailer ?? ''));

        if ($mailer !== '') {
            return $mailer;
        }

        return trim((string) ($row->payment_host ?? '')) !== '' ? 'smtp' : '';
    }

    /**
     * Indica si la cuenta de comprobantes reemplaza a la principal. SMTP
     * necesita servidor; sendmail y log funcionan solos con el mailer elegido.
     */
    private static function paymentConfigured(?EmailSetting $row): bool
    {
        if (! $row) {
            return false;
        }

        $mailer = self::paymentMailerName($row);

        if ($mailer === '') {
            return false;
        }

        if ($mailer === 'smtp') {
            return trim((string) ($row->payment_host ?? '')) !== '';
        }

        return true;
    }

    private static function envPasswordSet(): bool
    {
        $value = trim((string) config('mail.mailers.smtp.password'));

        return $value !== '' && $value !== 'null';
    }

    private static function envImapPasswordSet(): bool
    {
        $value = trim((string) config('emails.imap.password'));

        return $value !== '' && $value !== 'null';
    }

    private static function decrypt(EmailSetting $row, string $field): ?string
    {
        try {
            $value = $row->{$field};

            return $value === null ? null : (string) $value;
        } catch (Throwable $exception) {
            return null;
        }
    }
}
