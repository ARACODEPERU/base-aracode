<?php

namespace Modules\Emails\Support;

/**
 * Conecta un Mailable con su plantilla editable del módulo Emails.
 *
 * Cada Mailable declara su clave y sus datos. Si la plantilla no existe, está
 * inactiva o falla, `emailTemplateResult()` devuelve null y el Mailable usa su
 * vista Blade de siempre.
 */
trait UsesEmailTemplate
{
    private ?array $emailTemplateCache = null;

    private bool $emailTemplateLoaded = false;

    abstract protected function emailTemplateKey(): string;

    /**
     * @return array<string, mixed>
     */
    protected function emailTemplateData(): array
    {
        return [];
    }

    /**
     * @return array{subject: string, html: string}|null
     */
    protected function emailTemplateResult(): ?array
    {
        if ($this->emailTemplateLoaded) {
            return $this->emailTemplateCache;
        }

        $this->emailTemplateLoaded = true;

        try {
            $this->emailTemplateCache = app(EmailTemplateRenderer::class)
                ->render($this->emailTemplateKey(), $this->emailTemplateData());
        } catch (\Throwable $exception) {
            $this->emailTemplateCache = null;
        }

        return $this->emailTemplateCache;
    }
}
