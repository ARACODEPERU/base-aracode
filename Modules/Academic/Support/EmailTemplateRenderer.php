<?php

namespace Modules\Academic\Support;

use Illuminate\Support\Facades\Log;
use Modules\Academic\Entities\AcaEmailTemplate;
use Throwable;

/**
 * Resuelve qué HTML y qué asunto lleva un correo.
 *
 * Orden: plantilla guardada y activa → Blade de respaldo (null). Cualquier
 * error al leer o renderizar también cae al Blade: un correo nunca se pierde
 * por una plantilla mal guardada.
 */
class EmailTemplateRenderer
{
    private EmailTemplateEngine $engine;

    /** @var array<string, AcaEmailTemplate|null> */
    private array $rows = [];

    public function __construct(?EmailTemplateEngine $engine = null)
    {
        $this->engine = $engine ?? app(EmailTemplateEngine::class);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{subject: string, html: string}|null
     */
    public function render(string $key, array $data, ?string $fallbackSubject = null): ?array
    {
        try {
            $template = $this->row($key);

            if (! $template || ! $template->active || trim((string) $template->body) === '') {
                return null;
            }

            $subject = trim((string) $template->subject) !== ''
                ? (string) $template->subject
                : (string) $fallbackSubject;

            $html = $this->engine->render((string) $template->body, $data);
            $subject = $this->engine->render($subject, $data);

            if (str_contains($html, '{{') || str_contains($html, '}}') || trim($html) === '') {
                Log::warning('Plantilla de correo con marcas sin resolver; se usa el Blade de respaldo.', [
                    'template' => $key,
                ]);

                return null;
            }

            return ['subject' => $subject, 'html' => $html];
        } catch (Throwable $exception) {
            Log::warning('No se pudo renderizar la plantilla de correo; se usa el Blade de respaldo.', [
                'template' => $key,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Render para la vista previa: siempre devuelve el HTML posible.
     *
     * @param  array<string, mixed>|null  $data
     * @return array{subject: string, html: string}
     */
    public function preview(string $subject, string $html, ?array $data = null): array
    {
        $data = $data ?? EmailTemplateVariables::sample();

        return [
            'subject' => $this->engine->render($subject, $data),
            'html' => $this->engine->render($html, $data),
        ];
    }

    private function row(string $key): ?AcaEmailTemplate
    {
        if (! array_key_exists($key, $this->rows)) {
            $this->rows[$key] = AcaEmailTemplate::tableExists()
                ? AcaEmailTemplate::query()->where('key', $key)->first()
                : null;
        }

        return $this->rows[$key];
    }
}
