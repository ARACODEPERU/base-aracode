<?php

namespace Modules\Emails\Mail;

use App\Support\MailSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo armado desde el módulo Emails (redacción libre o envío de
 * factura/boleta). Los adjuntos se guardan antes en storage/app para que el
 * worker de la cola los encuentre al enviar.
 */
class ComposedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300];

    /**
     * @param  array<int, array{path: string, name: string}>  $files
     */
    public function __construct(
        public string $subjectLine,
        public string $htmlBody,
        public array $files = [],
        public bool $usePaymentSender = false,
    ) {
    }

    public function envelope(): Envelope
    {
        $from = $this->usePaymentSender
            ? new Address(MailSender::comprobantesAddress(), MailSender::comprobantesName())
            : null;

        return new Envelope(from: $from, subject: $this->subjectLine);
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
        $attachments = [];

        foreach ($this->files as $file) {
            $path = (string) ($file['path'] ?? '');
            $name = (string) ($file['name'] ?? basename($path));

            if ($path !== '' && is_file($path)) {
                $attachments[] = Attachment::fromPath($path)->as($name);
            }
        }

        return $attachments;
    }
}
