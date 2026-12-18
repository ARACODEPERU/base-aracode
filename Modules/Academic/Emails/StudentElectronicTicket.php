<?php

namespace Modules\Academic\Emails;

use App\Support\MailAttachmentResolver;
use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;
use Modules\Onlineshop\Entities\OnliSale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\SaleDocument;

class StudentElectronicTicket extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    /** @var array<string, mixed> */
    public array $data;

    private ?SaleDocument $saleCache = null;

    private bool $saleLoaded = false;

    public int $tries = 3;

    public array $backoff = [60, 300];

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(MailSender::comprobantesAddress(), MailSender::comprobantesName()),
            replyTo: MailSender::replyTo($this->data['for_mail'] ?? null, $this->data['for_name'] ?? null),
            subject: $this->emailTemplateResult()['subject'] ?? (string) ($this->data['title'] ?? 'Comprobante de pago'),
        );
    }

    public function content(): Content
    {
        $sale = $this->sale();

        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'academic::emails.student-electronic-ticket',
            with: [
                'data' => $this->data,
                'sale' => $sale,
            ],
        );
    }

    public function attachments(): array
    {
        $attachments = [];

        $pdf = MailAttachmentResolver::required(
            (string) ($this->data['file_path'] ?? ''),
            (string) ($this->data['file_name'] ?? 'comprobante.pdf'),
            $this->diskForPath($this->data['file_path'] ?? null),
        );
        $attachments[] = $pdf;

        $xml = MailAttachmentResolver::optional(
            $this->data['xml_file_path'] ?? null,
            $this->data['xml_file_name'] ?? null,
            $this->diskForPath($this->data['xml_file_path'] ?? null),
        );

        if ($xml instanceof Attachment) {
            $attachments[] = $xml;
        }

        return $attachments;
    }

    protected function emailTemplateKey(): string
    {
        return 'comprobante_electronico';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $sale = $this->sale();
        $cursos = [];
        // Símbolo según la moneda del comprobante (PEN por defecto, US$ si es dólar).
        $simbolo = strtoupper((string) ($sale?->invoice_type_currency ?: 'PEN')) === 'USD' ? 'US$' : 'S/';

        if ($sale) {
            foreach ($sale->items as $item) {
                $cursos[] = [
                    'titulo' => (string) ($item->decription_product ?? ''),
                    'monto' => $simbolo . ' ' . number_format((float) ($item->mto_total ?? 0), 2),
                ];
            }
        }

        return [
            'alumno' => ['nombre' => (string) ($this->data['for_name'] ?? '')],
            'empresa' => ['nombre' => (string) config('app.name')],
            'comprobante' => [
                'titulo' => (string) ($this->data['title'] ?? ''),
                'total' => $sale ? $simbolo . ' ' . number_format((float) $sale->overall_total, 2) : '',
                'cursos' => $cursos,
            ],
            'enlaces' => ['plataforma' => url('/login')],
        ];
    }

    private function sale(): ?SaleDocument
    {
        if (! $this->saleLoaded) {
            $this->saleLoaded = true;
            $this->saleCache = ! empty($this->data['document_id'])
                ? SaleDocument::with('items')->find($this->data['document_id'])
                : null;
        }

        return $this->saleCache;
    }

    public function failed(\Throwable $exception): void
    {
        if (! empty($this->data['onlisale_id'])) {
            OnliSale::whereKey($this->data['onlisale_id'])->update(['email_sent' => false]);
        }

        Log::error('StudentElectronicTicket failed', [
            'document_id' => $this->data['document_id'] ?? null,
            'onli_sale_id' => $this->data['onlisale_id'] ?? null,
            'recipient' => $this->data['for_mail'] ?? null,
            'message' => $exception->getMessage(),
        ]);
    }

    private function diskForPath(?string $path): string
    {
        return is_string($path) && str_contains(str_replace('\\', '/', $path), '/storage/app/')
            ? 'local'
            : 'public';
    }
}
