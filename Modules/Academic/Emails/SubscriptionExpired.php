<?php

namespace Modules\Academic\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Content;

class SubscriptionExpired extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public $subscription; // Objeto de suscripción para pasar datos a la vista del correo
    public $studentName;  // Nombre del estudiante

    /**
     * Create a new message instance.
     */
    public function __construct($subscription, $studentName)
    {
        $this->subscription = $subscription;
        $this->studentName = $studentName;
    }

    /**
     * Build the message.
     */
    public int $tries = 3;
    public array $backoff = [60, 300];

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(MailSender::address(), MailSender::name()),
            subject: $this->emailTemplateResult()['subject'] ?? '🔔 Tu suscripción académica ha expirado',
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'academic::emails.subscription-expired',
            with: [
                'subscription' => $this->subscription,
                'studentName' => $this->studentName,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function emailTemplateKey(): string
    {
        return 'suscripcion_vencida';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $subscription = $this->subscription;

        return [
            'alumno' => ['nombre' => (string) $this->studentName],
            'empresa' => ['nombre' => (string) config('app.name')],
            'suscripcion' => [
                'id' => (string) data_get($subscription, 'subscription_id', ''),
                'inicio' => (string) (($date = data_get($subscription, 'date_start')) ? \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : ''),
                'fin' => (string) (($date = data_get($subscription, 'date_end')) ? \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : ''),
            ],
            'enlaces' => ['plataforma' => (string) config('app.url')],
        ];
    }
}
