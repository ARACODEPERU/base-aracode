<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo de prueba de la pantalla Académico → Correos del módulo.
 *
 * Se envía de inmediato (no va a la cola) para que el admin vea el resultado en
 * el momento. Los adjuntos son los archivos de relleno de
 * EmailTemplateAttachments.
 */
class EmailTemplateTestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, Attachment>  $files
     */
    public function __construct(
        public string $subjectLine,
        public string $htmlBody,
        public array $files = [],
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->htmlBody);
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return $this->files;
    }
}
