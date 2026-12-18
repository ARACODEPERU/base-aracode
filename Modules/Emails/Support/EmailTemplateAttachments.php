<?php

namespace Modules\Emails\Support;

use Illuminate\Mail\Mailables\Attachment;

/**
 * Adjuntos falsos de los correos de prueba.
 *
 * Nunca lee un archivo real: sirve para comprobar que el correo llega
 * completo sin exponer datos de un alumno ni de un comprobante.
 */
class EmailTemplateAttachments
{
    /** @var array<string, string> */
    public const LABELS = [
        'comprobante_pdf' => 'Comprobante PDF (dice «Factura de prueba»)',
        'comprobante_xml' => 'XML del comprobante (vacío)',
        'comprobante_cdr' => 'CDR del comprobante (ZIP de prueba)',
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
                $attachments[] = Attachment::fromData(
                    fn () => "%PDF-1.4\n% Factura de prueba\n",
                    'comprobante-de-prueba.pdf'
                )->withMime('application/pdf');

                continue;
            }

            if ($kind === 'comprobante_xml') {
                $attachments[] = Attachment::fromData(
                    fn () => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n",
                    'comprobante-de-prueba.xml'
                )->withMime('text/xml');

                continue;
            }

            if ($kind === 'comprobante_cdr') {
                $attachments[] = Attachment::fromData(
                    fn () => "PK\x03\x04CDR de prueba",
                    'CDR-comprobante-de-prueba.zip'
                )->withMime('application/zip');

                continue;
            }

            $attachments[] = Attachment::fromData(
                fn () => 'Documento de prueba',
                'documento-de-prueba.txt'
            )->withMime('text/plain');
        }

        return $attachments;
    }
}
