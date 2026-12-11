<?php

namespace Modules\Academic\Emails;

use App\Support\MailSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Academic\Entities\AcaSubscriptionPreapproval;
use Modules\Academic\Support\UsesEmailTemplate;

/**
 * Aviso de suspensión: terminaron los días de gracia sin cobro aprobado.
 *
 * El alumno conserva su historial, pero necesita renovar manualmente para
 * volver a acceder a los contenidos.
 */
class SubscriptionGraceExpired extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public AcaSubscriptionPreapproval $preapproval,
        public string $studentName,
        public int $graceDays = 3,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(MailSender::address(), MailSender::name()),
            subject: $this->emailTemplateResult()['subject'] ?? '🔒 Tu suscripción académica quedó suspendida',
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'academic::emails.subscription-grace-expired',
            with: [
                'preapproval' => $this->preapproval,
                'studentName' => $this->studentName,
                'graceDays' => $this->graceDays,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function emailTemplateKey(): string
    {
        return 'suscripcion_gracia_vencida';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        return [
            'alumno' => ['nombre' => $this->studentName],
            'empresa' => ['nombre' => (string) config('app.name')],
            'suscripcion' => [
                'plan' => (string) ($this->preapproval->subscription?->title ?? 'mensual'),
                'monto' => number_format((float) $this->preapproval->amount, 2),
                'moneda' => (string) $this->preapproval->currency_id,
                'dias_gracia' => (string) $this->graceDays,
            ],
            'enlaces' => ['plataforma' => (string) config('app.url')],
        ];
    }
}
