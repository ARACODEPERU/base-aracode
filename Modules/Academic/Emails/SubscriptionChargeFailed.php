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
 * Aviso del primer intento de cobro mensual rechazado.
 *
 * Se envía el mismo día del fallo: el acceso sigue vigente mientras MercadoPago
 * reintenta dentro de los días de gracia configurados.
 */
class SubscriptionChargeFailed extends Mailable implements ShouldQueue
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
            subject: $this->emailTemplateResult()['subject'] ?? '⚠️ No pudimos cobrar tu suscripción académica',
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'academic::emails.subscription-charge-failed',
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
        return 'suscripcion_cobro_fallido';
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
