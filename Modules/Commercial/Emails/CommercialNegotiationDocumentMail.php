<?php

namespace Modules\Commercial\Emails;

use App\Models\SaleDocument;
use App\Support\MailAttachmentResolver;
use App\Support\MailSender;
use Modules\Academic\Support\UsesEmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Commercial\Entities\CommercialNegotiation;

class CommercialNegotiationDocumentMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public CommercialNegotiation $negotiation;
    /** Una negociacion gratuita no emite comprobante: en ese caso llega null. */
    public ?SaleDocument $document;
    /** @var array<string, mixed> */
    public array $dataFile;
    /** @var array<string, string>|null */
    public ?array $credentials;
    public int $tries = 3;
    public array $backoff = [60, 300];

    /**
     * El comprobante es opcional porque una negociacion gratuita (precio 0) no genera uno:
     * el correo sale igual, con el detalle del acuerdo y las credenciales de acceso.
     *
     * @param array<string, mixed> $dataFile
     * @param array<string, string>|null $credentials
     */
    public function __construct(CommercialNegotiation $negotiation, ?SaleDocument $document = null, array $dataFile = [], ?array $credentials = null)
    {
        $this->negotiation = $negotiation;
        $this->document = $document;
        $this->dataFile = $dataFile;
        $this->credentials = $credentials;
    }

    public function envelope(): Envelope
    {
        // Con comprobante adjunto sale por la cuenta de comprobantes de pago;
        // en una negociación gratuita (sin comprobante) usa la cuenta principal.
        $from = $this->document
            ? new Address(MailSender::comprobantesAddress('informes@globalcpaperu.com'), MailSender::comprobantesName())
            : new Address(MailSender::address('informes@globalcpaperu.com'), MailSender::name());

        return new Envelope(
            from: $from,
            replyTo: MailSender::replyTo(
                $this->negotiation->client?->email,
                $this->negotiation->client?->full_name,
            ),
            subject: $this->emailTemplateResult()['subject'] ?? '¡Tu inscripción ha sido confirmada! 🎉',
        );
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'commercial::emails.commercial-negotiation-document',
            with: [
                'negotiation' => $this->negotiation,
                'document' => $this->document,
                'credentials' => $this->credentials,
            ],
        );
    }

    public function attachments(): array
    {
        $attachments = [];

        // Sin comprobante no hay adjuntos que mandar (negociacion gratuita).
        if (! $this->document) {
            return $attachments;
        }

        $pdf = $this->dataFile['pdf'] ?? null;

        if (! is_array($pdf) || empty($pdf['filePath'])) {
            throw new \RuntimeException('El PDF del comprobante es obligatorio para enviar el correo.');
        }

        $attachments[] = MailAttachmentResolver::required(
            (string) $pdf['filePath'],
            (string) ($pdf['fileName'] ?? 'comprobante.pdf'),
            $this->diskForPath((string) $pdf['filePath']),
        );

        $xml = $this->dataFile['xml'] ?? null;

        if (is_array($xml) && ! empty($xml['filePath'])) {
            $optional = MailAttachmentResolver::optional(
                (string) $xml['filePath'],
                (string) ($xml['fileName'] ?? 'comprobante.xml'),
                $this->diskForPath((string) $xml['filePath']),
            );

            if ($optional instanceof Attachment) {
                $attachments[] = $optional;
            }
        }

        return $attachments;
    }

    protected function emailTemplateKey(): string
    {
        return 'inscripcion_confirmada';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $negotiation = $this->negotiation;
        $document = $this->document;
        $credentials = $this->credentials;
        $clientData = is_array($negotiation->client_data ?? null) ? $negotiation->client_data : [];
        $cursos = [];

        foreach ($negotiation->items ?? [] as $item) {
            $cursos[] = ['titulo' => (string) ($item->title ?? '')];
        }

        $schedule = is_array($negotiation->schedule ?? null) ? $negotiation->schedule : [];
        $firstDueDate = ! empty($schedule[0]['due_date'])
            ? \Illuminate\Support\Carbon::parse($schedule[0]['due_date'])->format('d/m/Y')
            : '';

        return [
            'alumno' => [
                'nombre' => (string) ($clientData['full_name'] ?? $negotiation->client?->full_name ?? 'estudiante'),
            ],
            'empresa' => ['nombre' => (string) config('app.name')],
            'comprobante' => $document ? [
                'tipo' => ($document->invoice_type_doc ?? null) == '01' ? 'FACTURA' : 'BOLETA',
                'serie' => (string) ($document->invoice_serie ?? ''),
                'numero' => (string) ($document->invoice_correlative ?? ''),
                'titulo' => 'Comprobante de tu inscripción',
            ] : [],
            'credenciales' => ! empty($credentials['username']) ? [
                'usuario' => (string) $credentials['username'],
                'clave' => (string) ($credentials['password'] ?? ''),
            ] : [],
            'acuerdo' => [
                'titulo' => (string) ($negotiation->title ?? ''),
                'cursos' => $cursos,
                'total' => (float) $negotiation->total_price === 0.0
                    ? 'GRATIS'
                    : trim((string) $negotiation->currency . ' ' . number_format((float) $negotiation->total_price, 2)),
                'fecha' => ($negotiation->verified_at ?? now())->format('d/m/Y H:i'),
            ],
            'pago' => [
                'tipo' => $negotiation->payment_type === 'installments' ? 'Pago en cuotas' : 'Pago único',
                'cuotas' => (string) count($schedule),
                'primera_cuota' => $firstDueDate,
                'plazo_dias' => (string) ($negotiation->single_payment_days ?? '--'),
                'medio' => (string) \Modules\Commercial\Entities\CommercialNegotiation::paymentMethodLabel($negotiation->payment_method),
            ],
            'empresa_factura' => (($negotiation->invoice->invoice_type ?? null) === 'factura') ? [
                'ruc' => (string) ($negotiation->invoice->ruc ?? 'No registrado'),
                'razon_social' => (string) ($negotiation->invoice->razon_social ?? 'No registrado'),
                'direccion' => (string) ($negotiation->invoice->direccion ?? 'No registrado'),
            ] : [],
            'enlaces' => ['plataforma' => url('/login')],
        ];
    }

    public function failed(\Throwable $exception): void
    {
        $negotiation = $this->negotiation->fresh();

        if ($negotiation) {
            $progress = $negotiation->process_progress ?? [];
            $progress = array_values(array_filter($progress, fn ($step) => $step !== 'email'));

            $negotiation->update([
                'email_sent_at' => null,
                'process_progress' => $progress,
            ]);
        }

        Log::error('CommercialNegotiationDocumentMail failed', [
            'negotiation_id' => $this->negotiation->getKey(),
            'document_id' => $this->document?->getKey(),
            'message' => $exception->getMessage(),
        ]);
    }

    private function diskForPath(string $path): string
    {
        return str_contains(str_replace('\\', '/', $path), '/storage/app/') ? 'local' : 'public';
    }
}
