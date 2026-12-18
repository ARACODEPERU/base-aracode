<?php

namespace Modules\Integrationhub\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Emails\Support\UsesEmailTemplate;

class CarritoAbandonadoMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public string $name;
    public array $items;
    public string $total;

    public function __construct(string $name, array $items, string $total)
    {
        $this->name = $name;
        $this->items = $items;
        $this->total = $total;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailTemplateResult()['subject'] ?? '¡Tus cursos te están esperando!',
        );
    }

    protected function emailTemplateKey(): string
    {
        return 'carrito_abandonado';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        $items = [];

        foreach ($this->items as $item) {
            $items[] = [
                'nombre' => (string) (is_array($item) ? ($item['name'] ?? $item['nombre'] ?? 'Curso') : $item),
            ];
        }

        return [
            'alumno' => ['nombre' => $this->name],
            'carrito' => [
                'items' => $items,
                'total' => (string) $this->total,
            ],
            'enlaces' => ['carrito' => url('/carrito')],
            'empresa' => ['nombre' => (string) config('app.name')],
        ];
    }

    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'integrationhub::emails.carrito-abandonado',
            with: [
                'name' => $this->name,
                'items' => $this->items,
                'total' => $this->total,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
