<?php

namespace Modules\Emails\Support;

use Illuminate\Support\Facades\Log;
use Modules\Emails\Entities\EmailTemplate;
use Throwable;

/**
 * Resuelve qué HTML y qué asunto lleva un correo editable.
 *
 * Orden: plantilla guardada y activa → null (el Mailable usa su Blade de
 * respaldo). Cualquier error también devuelve null para no perder el correo.
 */
class EmailTemplateRenderer
{
    private EmailTemplateEngine $engine;

    /** @var array<string, EmailTemplate|null> */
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
            if (! EmailTemplate::tableExists()) {
                return null;
            }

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

    private function row(string $key): ?EmailTemplate
    {
        if (! array_key_exists($key, $this->rows)) {
            $this->rows[$key] = EmailTemplate::query()->where('key', $key)->first();
        }

        return $this->rows[$key];
    }
}
