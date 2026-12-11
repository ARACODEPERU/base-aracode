<?php

namespace App\Mail;

use App\Models\Person;
use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentPasswordRecoveryMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public int $tries = 3;
    public array $backoff = [60, 300];

    public Person $person;
    public string $resetUrl;

    public function __construct(Person $person, string $resetUrl)
    {
        $this->person = $person;
        $this->resetUrl = $resetUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                MailSender::address(),
                MailSender::name()
            ),
            subject: $this->emailTemplateResult()['subject'] ?? ('Recuperar contraseña - ' . config('app.name')),
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'emails.student_password_recovery',
            with: [
                'person' => $this->person,
                'resetUrl' => $this->resetUrl,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function emailTemplateKey(): string
    {
        return 'recuperar_clave';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        return [
            'alumno' => ['nombre' => (string) ($this->person->names ?? $this->person->full_name ?? '')],
            'empresa' => ['nombre' => (string) config('app.name')],
            'enlaces' => ['recuperar_clave' => $this->resetUrl],
        ];
    }
}
