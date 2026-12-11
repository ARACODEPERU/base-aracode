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
use Modules\Academic\Entities\AcaSubscriptionPayment;
use Modules\Academic\Entities\AcaSubscriptionPreapproval;
use Modules\Academic\Support\UsesEmailTemplate;

/**
 * Aviso al alumno de que su suscripción mensual se renovó correctamente.
 *
 * Lo envía SubscriptionRecurringNotifier al registrar un cobro autorizado.
 */
class SubscriptionRenewed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public AcaSubscriptionPreapproval $preapproval,
        public AcaSubscriptionPayment $payment,
        public string $studentName,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(MailSender::address(), MailSender::name()),
            subject: $this->emailTemplateResult()['subject'] ?? '✅ Tu suscripción académica se renovó',
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'academic::emails.subscription-renewed',
            with: [
                'preapproval' => $this->preapproval,
                'payment' => $this->payment,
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
        return 'suscripcion_renovada';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        return [
            'alumno' => ['nombre' => $this->studentName],
            'empresa' => ['nombre' => (string) config('app.name')],
            'suscripcion' => [
                'plan' => (string) ($this->preapproval->subscription?->title ?? 'mensual'),
                'monto' => number_format((float) $this->payment->amount, 2),
                'moneda' => (string) $this->preapproval->currency_id,
                'periodo_inicio' => (string) ($this->payment->date_start?->format('d/m/Y') ?? ''),
                'periodo_fin' => (string) ($this->payment->date_end?->format('d/m/Y') ?? ''),
                'proximo_cobro' => (string) ($this->preapproval->next_payment_date?->format('d/m/Y') ?? ''),
            ],
            'enlaces' => ['plataforma' => (string) config('app.url')],
        ];
    }
}
