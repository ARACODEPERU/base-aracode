<?php

namespace Modules\Academic\Support;

use Illuminate\Mail\Mailables\Attachment;

/**
 * Adjuntos falsos de los correos de prueba.
 *
 * Nunca lee un archivo real: el PDF dice "Factura de prueba", el XML va vacío y
 * cualquier otro documento dice "Documento de prueba". Así se comprueba que el
 * correo llega completo sin exponer datos de un alumno ni de un comprobante.
 */
class EmailTemplateAttachments
{
    /** @var array<string, string> */
    public const LABELS = [
        'comprobante_pdf' => 'Comprobante PDF (dice «Factura de prueba»)',
        'comprobante_xml' => 'XML del comprobante (vacío)',
        'documento' => 'Documento genérico (dice «Documento de prueba»)',
    ];

    /**
     * @param  array<int, string>  $kinds
     * @return array<int, Attachment>
     */
    public static function placeholders(array $kinds): array
    {
        $attachments = [];

        foreach (array_unique($kinds) as $kind) {
            if ($kind === 'comprobante_pdf') {
                $attachments[] = Attachment::fromData(fn () => TestPdf::factura(), 'comprobante-de-prueba.pdf')
                    ->withMime('application/pdf');

                continue;
            }

            if ($kind === 'comprobante_xml') {
                $attachments[] = Attachment::fromData(
                    fn () => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n",
                    'comprobante-de-prueba.xml',
                )->withMime('text/xml');

                continue;
            }

            $attachments[] = Attachment::fromData(
                fn () => 'Documento de prueba',
                'documento-de-prueba.txt',
            )->withMime('text/plain');
        }

        return $attachments;
    }
}
