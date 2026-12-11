<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;

class StudentRegistrationMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public int $tries = 3;
    public array $backoff = [60, 300];

    /**
     * Create a new message instance.
     */

    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(MailSender::address('capacitacion@globalcpaperu.com'), MailSender::name()),
            subject: $this->emailTemplateResult()['subject'] ?? 'Bienvenido a CPA Academy',
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'emails.grattitude_landing',
            with: ['data' => $this->data],
        );
    }

    protected function emailTemplateKey(): string
    {
        return 'bienvenida_web';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $cursos = [];

        foreach ((array) data_get($this->data, 'courses', []) as $course) {
            $cursos[] = [
                'titulo' => (string) data_get($course, 'name', ''),
                'descripcion' => (string) data_get($course, 'description', ''),
                'imagen' => (string) data_get($course, 'image', ''),
            ];
        }

        return [
            'alumno' => [
                'nombre' => (string) data_get($this->data, 'names', ''),
                'correo' => (string) data_get($this->data, 'email', ''),
            ],
            'empresa' => ['nombre' => (string) config('app.name')],
            'credenciales' => [
                'usuario' => (string) data_get($this->data, 'user', ''),
                'clave' => (string) data_get($this->data, 'password', ''),
            ],
            'acuerdo' => ['cursos' => $cursos],
            'enlaces' => ['plataforma' => url('/login')],
        ];
    }
    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
