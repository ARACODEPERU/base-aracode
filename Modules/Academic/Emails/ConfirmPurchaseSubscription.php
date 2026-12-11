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

class ConfirmPurchaseSubscription extends Mailable implements ShouldQueue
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
            subject: $this->emailTemplateResult()['subject'] ?? ('Confirmación de compra de suscripción - ' . config('app.name')),
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'academic::emails.subscription_gratitude',
            with: ['data' => $this->data],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    protected function emailTemplateKey(): string
    {
        return 'suscripcion_gracias';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $data = $this->data;

        return [
            'alumno' => [
                'nombre' => (string) (data_get($data, 'clie_full_name') ?? data_get($data, 'names') ?? data_get($data, 'full_name') ?? ''),
            ],
            'empresa' => ['nombre' => (string) config('app.name')],
            'suscripcion' => [
                'plan' => (string) (data_get($data, 'title') ?? data_get($data, 'subscription.title') ?? 'mensual'),
            ],
            'enlaces' => ['plataforma' => url('/login')],
        ];
    }
}
