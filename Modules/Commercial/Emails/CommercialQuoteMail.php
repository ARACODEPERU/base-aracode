<?php

namespace Modules\Commercial\Emails;

use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Commercial\Entities\CommercialNegotiation;

class CommercialQuoteMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public $negotiation;

    /** @var int Número máximo de intentos, compatible con el worker general. */
    public $tries = 3;

    /** @var array<int, int> Demoras entre reintentos, en segundos. */
    public $backoff = [60, 300];

    public function __construct(CommercialNegotiation $negotiation)
    {
        $this->negotiation = $negotiation;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                MailSender::address('contacto@globalcpa.com'),
                MailSender::name()
            ),
            subject: $this->emailTemplateResult()['subject']
                ?? ('Tu cotizacion: ' . $this->negotiation->title . ' - ' . config('app.name')),
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'commercial::emails.commercial-quote',
            with: [
                'negotiation' => $this->negotiation,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function emailTemplateKey(): string
    {
        return 'cotizacion_enviada';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $negotiation = $this->negotiation;
        $cursos = [];

        foreach ($negotiation->items ?? [] as $item) {
            $cursos[] = [
                'titulo' => (string) ($item->title ?? ''),
                'precio' => trim((string) $negotiation->currency . ' ' . number_format((float) ($item->price ?? 0), 2)),
            ];
        }

        try {
            $quoteUrl = route('comm_negotiations_public_show', $negotiation->token);
        } catch (\Throwable $exception) {
            $quoteUrl = url('/commercial/negociacion/' . $negotiation->token);
        }

        return [
            'empresa' => ['nombre' => (string) config('app.name')],
            'acuerdo' => [
                'titulo' => (string) ($negotiation->title ?? ''),
                'cursos' => $cursos,
                'total' => trim((string) $negotiation->currency . ' ' . number_format((float) $negotiation->total_price, 2)),
                'fecha' => now()->format('d/m/Y H:i'),
            ],
            'asesor' => ['nombre' => (string) ($negotiation->contact_detail ?: 'No registrado')],
            'pago' => [
                'medio' => (string) (\Modules\Commercial\Entities\CommercialNegotiation::paymentMethodLabel($negotiation->payment_method) ?: 'Por definir'),
                'plazo_dias' => (string) ($negotiation->single_payment_days ?? ''),
            ],
            'enlaces' => ['cotizacion' => $quoteUrl],
        ];
    }
}
