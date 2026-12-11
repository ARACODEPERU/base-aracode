<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Address;
use App\Models\Person;
use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;

class ThankYouAccessMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public int $tries = 3;
    public array $backoff = [60, 300];

    public $person;

    public function __construct($person)
    {
        $this->person = $person instanceof Person ? $person : Person::find($person);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                MailSender::address(),
                MailSender::name()
            ),
            subject: $this->emailTemplateResult()['subject'] ?? ('Gracias por estar con nosotros - ' . config('app.name')),
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'layouts.email_gratitude_access',
            with: [
                'person' => $this->person,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function emailTemplateKey(): string
    {
        return 'acceso_alumno';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        return [
            'alumno' => [
                'nombre' => (string) ($this->person?->full_name ?? ''),
                'correo' => (string) ($this->person?->email ?? ''),
            ],
            'empresa' => ['nombre' => (string) config('app.name')],
            'enlaces' => ['plataforma' => url('/login')],
        ];
    }
}
