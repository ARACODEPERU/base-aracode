<?php

namespace Modules\Academic\Emails;

use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CratitudeCoursePurchase extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public mixed $data;
    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(mixed $data)
    {
        $this->data = $data;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(MailSender::address(), MailSender::name()),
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
            view: 'academic::emails.email_gratitude',
            with: ['data' => $this->data],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function emailTemplateKey(): string
    {
        return 'compra_curso_gracias';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $data = $this->data;
        $cursos = [];

        if (is_object($data) && isset($data->details)) {
            foreach ($data->details as $course) {
                $cursos[] = [
                    'titulo' => (string) ($course->description ?? ''),
                    'imagen' => (string) ($course->image ?? ''),
                ];
            }
        }

        return [
            'alumno' => [
                'nombre' => (string) (is_object($data) ? ($data->clie_full_name ?? '') : ($data['clie_full_name'] ?? '')),
                'correo' => (string) (is_object($data) ? ($data->email ?? '') : ($data['email'] ?? '')),
            ],
            'empresa' => ['nombre' => (string) config('app.name')],
            'acuerdo' => ['cursos' => $cursos],
            'enlaces' => ['plataforma' => url('/login')],
        ];
    }
}
