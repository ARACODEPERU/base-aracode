<?php

namespace Modules\Academic\Support;

/**
 * Catálogo de los 13 correos del módulo Académico.
 *
 * Cada entrada fija la clave interna (la que usan los Mailables), el nombre que
 * ve el admin, el Blade de respaldo, el asunto original, las variables
 * permitidas, los adjuntos que lleva y el HTML semilla (el diseño de hoy).
 */
class EmailTemplateCatalog
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'inscripcion_confirmada' => [
                'name' => 'Inscripción confirmada (alumno)',
                'group' => 'Negociación',
                'description' => 'Se envía al alumno cuando se aprueba su negociación. Lleva credenciales y el comprobante adjunto.',
                'view' => 'commercial::emails.commercial-negotiation-document',
                'subject' => '¡Tu inscripción ha sido confirmada! 🎉',
                'tokens' => [
                    'alumno.nombre',
                    'empresa.nombre',
                    'comprobante.tipo', 'comprobante.serie', 'comprobante.numero',
                    'acuerdo.cursos', 'acuerdo.total',
                    'pago.tipo', 'pago.cuotas', 'pago.primera_cuota', 'pago.plazo_dias', 'pago.medio',
                    'acuerdo.fecha',
                    'empresa_factura.ruc', 'empresa_factura.razon_social', 'empresa_factura.direccion',
                    'credenciales.usuario', 'credenciales.clave',
                    'enlaces.plataforma',
                ],
                'loops' => ['acuerdo.cursos' => ['titulo']],
                'attachments' => ['comprobante_pdf', 'comprobante_xml'],
                'seed' => 'inscripcion_confirmada.html',
            ],

            'negociacion_confirmada_interna' => [
                'name' => 'Negociación confirmada (equipo)',
                'group' => 'Negociación',
                'description' => 'Aviso interno para el asesor y los administradores cuando el cliente acepta la cotización.',
                'view' => 'emails.commercial_negotiation_confirmed',
                'subject' => 'Negociacion confirmada por el cliente - ' . config('app.name'),
                'tokens' => [
                    'empresa.nombre',
                    'cliente.nombre', 'cliente.documento', 'cliente.correo', 'cliente.telefono',
                    'cliente.ubicacion', 'cliente.direccion',
                    'acuerdo.titulo', 'acuerdo.cursos', 'acuerdo.cantidad', 'acuerdo.total',
                    'acuerdo.fecha', 'acuerdo.estado',
                    'asesor.nombre',
                    'pago.medio', 'pago.plazo_dias',
                    'enlaces.revision',
                ],
                'loops' => ['acuerdo.cursos' => ['titulo']],
                'attachments' => [],
                'seed' => 'negociacion_confirmada_interna.html',
            ],

            'cotizacion_enviada' => [
                'name' => 'Cotización enviada',
                'group' => 'Negociación',
                'description' => 'Correo con el enlace público de la cotización para que el cliente la revise y acepte.',
                'view' => 'commercial::emails.commercial-quote',
                'subject' => 'Tu cotizacion: {{acuerdo.titulo}} - ' . config('app.name'),
                'tokens' => [
                    'empresa.nombre',
                    'acuerdo.titulo', 'acuerdo.cursos', 'acuerdo.total',
                    'acuerdo.fecha',
                    'asesor.nombre',
                    'pago.medio', 'pago.plazo_dias',
                    'enlaces.cotizacion',
                ],
                'loops' => ['acuerdo.cursos' => ['titulo', 'precio']],
                'attachments' => [],
                'seed' => 'cotizacion_enviada.html',
            ],

            'comprobante_electronico' => [
                'name' => 'Comprobante electrónico',
                'group' => 'Comprobantes',
                'description' => 'Comprobante de pago al alumno. Lleva el PDF y el XML adjuntos.',
                'view' => 'academic::emails.student-electronic-ticket',
                'subject' => '{{comprobante.titulo}}',
                'tokens' => [
                    'alumno.nombre',
                    'empresa.nombre',
                    'comprobante.titulo', 'comprobante.cursos', 'comprobante.total',
                    'enlaces.plataforma',
                ],
                'loops' => ['comprobante.cursos' => ['titulo', 'monto']],
                'attachments' => ['comprobante_pdf', 'comprobante_xml'],
                'seed' => 'comprobante_electronico.html',
            ],

            'compra_curso_gracias' => [
                'name' => 'Gracias por tu compra (curso)',
                'group' => 'Cursos',
                'description' => 'Bienvenida al alumno con los datos de acceso y los cursos comprados.',
                'view' => 'academic::emails.email_gratitude',
                'subject' => 'Gracias por estar con nosotros - ' . config('app.name'),
                'tokens' => [
                    'alumno.nombre', 'alumno.correo',
                    'empresa.nombre',
                    'acuerdo.cursos',
                    'enlaces.plataforma',
                ],
                'loops' => ['acuerdo.cursos' => ['titulo', 'imagen']],
                'attachments' => [],
                'seed' => 'compra_curso_gracias.html',
            ],

            'suscripcion_gracias' => [
                'name' => 'Gracias por suscribirte',
                'group' => 'Suscripciones',
                'description' => 'Confirmación de compra de una suscripción.',
                'view' => 'academic::emails.subscription_gratitude',
                'subject' => 'Confirmación de compra de suscripción - ' . config('app.name'),
                'tokens' => ['alumno.nombre', 'suscripcion.plan', 'enlaces.plataforma'],
                'loops' => [],
                'attachments' => [],
                'seed' => 'suscripcion_gracias.html',
            ],

            'suscripcion_renovada' => [
                'name' => 'Suscripción renovada',
                'group' => 'Suscripciones',
                'description' => 'Aviso de cobro mensual aprobado.',
                'view' => 'academic::emails.subscription-renewed',
                'subject' => '✅ Tu suscripción académica se renovó',
                'tokens' => [
                    'alumno.nombre',
                    'suscripcion.plan', 'suscripcion.monto', 'suscripcion.moneda',
                    'suscripcion.periodo_inicio', 'suscripcion.periodo_fin', 'suscripcion.proximo_cobro',
                    'enlaces.plataforma',
                ],
                'loops' => [],
                'attachments' => [],
                'seed' => 'suscripcion_renovada.html',
            ],

            'suscripcion_cobro_fallido' => [
                'name' => 'Cobro de suscripción rechazado',
                'group' => 'Suscripciones',
                'description' => 'Primer intento de cobro rechazado; el acceso sigue activo durante los días de gracia.',
                'view' => 'academic::emails.subscription-charge-failed',
                'subject' => '⚠️ No pudimos cobrar tu suscripción académica',
                'tokens' => [
                    'alumno.nombre',
                    'suscripcion.plan', 'suscripcion.monto', 'suscripcion.moneda', 'suscripcion.dias_gracia',
                    'enlaces.plataforma',
                ],
                'loops' => [],
                'attachments' => [],
                'seed' => 'suscripcion_cobro_fallido.html',
            ],

            'suscripcion_gracia_vencida' => [
                'name' => 'Suscripción suspendida',
                'group' => 'Suscripciones',
                'description' => 'Terminaron los días de reintento sin cobro aprobado.',
                'view' => 'academic::emails.subscription-grace-expired',
                'subject' => '🔒 Tu suscripción académica quedó suspendida',
                'tokens' => [
                    'alumno.nombre',
                    'suscripcion.plan', 'suscripcion.monto', 'suscripcion.moneda', 'suscripcion.dias_gracia',
                    'enlaces.plataforma',
                ],
                'loops' => [],
                'attachments' => [],
                'seed' => 'suscripcion_gracia_vencida.html',
            ],

            'suscripcion_vencida' => [
                'name' => 'Suscripción vencida',
                'group' => 'Suscripciones',
                'description' => 'La suscripción llegó a su fecha de fin.',
                'view' => 'academic::emails.subscription-expired',
                'subject' => '🔔 Tu suscripción académica ha expirado',
                'tokens' => [
                    'alumno.nombre',
                    'suscripcion.id', 'suscripcion.inicio', 'suscripcion.fin',
                ],
                'loops' => [],
                'attachments' => [],
                'seed' => 'suscripcion_vencida.html',
            ],

            'acceso_alumno' => [
                'name' => 'Acceso al alumno',
                'group' => 'Accesos',
                'description' => 'Credenciales de acceso que envía el equipo desde la ficha del alumno.',
                'view' => 'layouts.email_gratitude_access',
                'subject' => 'Gracias por estar con nosotros - ' . config('app.name'),
                'tokens' => ['alumno.nombre', 'alumno.correo', 'empresa.nombre', 'enlaces.plataforma'],
                'loops' => [],
                'attachments' => [],
                'seed' => 'acceso_alumno.html',
            ],

            'recuperar_clave' => [
                'name' => 'Recuperar contraseña',
                'group' => 'Accesos',
                'description' => 'Enlace para crear una contraseña nueva.',
                'view' => 'emails.student_password_recovery',
                'subject' => 'Recuperar contraseña - ' . config('app.name'),
                'tokens' => ['alumno.nombre', 'empresa.nombre', 'enlaces.recuperar_clave'],
                'loops' => [],
                'attachments' => [],
                'seed' => 'recuperar_clave.html',
            ],

            'bienvenida_web' => [
                'name' => 'Bienvenida del registro web',
                'group' => 'Accesos',
                'description' => 'Correo automático del registro público: cursos y credenciales del campus.',
                'view' => 'emails.grattitude_landing',
                'subject' => 'Bienvenido a CPA Academy',
                'tokens' => [
                    'alumno.nombre', 'empresa.nombre',
                    'credenciales.usuario', 'credenciales.clave',
                    'acuerdo.cursos',
                    'enlaces.plataforma',
                ],
                'loops' => ['acuerdo.cursos' => ['titulo', 'descripcion', 'imagen']],
                'attachments' => [],
                'seed' => 'bienvenida_web.html',
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** @return array<int, string> */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /** @return array<int, string> */
    public static function tokens(string $key): array
    {
        return self::find($key)['tokens'] ?? [];
    }

    /**
     * Todas las variables del módulo, sin importar el correo.
     *
     * Sirve para distinguir un nombre mal escrito (error) de una variable que
     * existe pero no tiene datos en el correo elegido (aviso).
     *
     * @return array<int, string>
     */
    public static function allTokens(): array
    {
        $tokens = [];

        foreach (self::all() as $definition) {
            $tokens = array_merge($tokens, $definition['tokens'] ?? []);
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Nombres relativos permitidos dentro de los bloques repetibles.
     *
     * @return array<int, string>
     */
    public static function loopFields(string $key): array
    {
        $fields = [];

        foreach ((self::find($key)['loops'] ?? []) as $names) {
            foreach ($names as $name) {
                $fields[] = $name;
            }
        }

        return array_values(array_unique($fields));
    }

    /** @return array<int, string> */
    public static function attachmentKinds(string $key): array
    {
        return self::find($key)['attachments'] ?? [];
    }

    /** HTML de arranque: el diseño que se usa hoy en producción. */
    public static function seedHtml(string $key): string
    {
        $file = self::find($key)['seed'] ?? null;

        if (! $file) {
            return '';
        }

        $path = __DIR__ . '/../Resources/views/email-templates/' . $file;

        return is_file($path) ? (string) file_get_contents($path) : '';
    }
}
