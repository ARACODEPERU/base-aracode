<?php

namespace Modules\Academic\Support;

use DOMDocument;
use Throwable;

/**
 * Verificador de una plantilla de correo.
 *
 * Bloquea: asunto vacío o con saltos de línea, HTML roto, tokens mal escritos,
 * tokens fuera del catálogo, Blade o PHP, etiquetas activas (script, iframe,
 * on*) y bloques sin cerrar. Avisa, sin bloquear: enlaces http://, imágenes sin
 * alt y variables del catálogo que la plantilla no usa.
 */
class EmailTemplateValidator
{
    private const MAX_BYTES = 400000;

    /**
     * Etiquetas HTML5 que libxml no conoce (valida como HTML4) y marca como
     * "Tag X invalid" aunque son correctas. Esos avisos se ignoran.
     */
    private const HTML5_TAGS = [
        'article', 'aside', 'details', 'figcaption', 'figure', 'footer',
        'header', 'main', 'mark', 'nav', 'picture', 'section', 'summary', 'time',
    ];

    private EmailTemplateEngine $engine;

    public function __construct(?EmailTemplateEngine $engine = null)
    {
        $this->engine = $engine ?? app(EmailTemplateEngine::class);
    }

    /**
     * @return array{errors: array<int, array{line: int, message: string}>, warnings: array<int, array{line: int, message: string}>}
     */
    public function inspect(string $key, string $subject, string $html): array
    {
        $errors = [];
        $warnings = [];

        if (trim($subject) === '') {
            $errors[] = ['line' => 0, 'message' => 'El asunto no puede quedar vacío.'];
        }

        if (preg_match('/[\r\n]/', $subject)) {
            $errors[] = ['line' => 0, 'message' => 'El asunto no puede tener saltos de línea.'];
        }

        if (mb_strlen($subject) > 255) {
            $errors[] = ['line' => 0, 'message' => 'El asunto supera los 255 caracteres.'];
        }

        if (trim($html) === '') {
            $errors[] = ['line' => 0, 'message' => 'El HTML del correo no puede quedar vacío.'];

            return ['errors' => $errors, 'warnings' => $warnings];
        }

        if (strlen($html) > self::MAX_BYTES) {
            $errors[] = ['line' => 0, 'message' => 'El HTML supera el tamaño máximo permitido (400 KB).'];
        }

        foreach ($this->blockedSnippets($html) as $snippet) {
            $errors[] = [
                'line' => $this->engine->lineOf($html, (int) strpos($html, $snippet)),
                'message' => 'No se permite usar «' . $snippet . '» en la plantilla.',
            ];
        }

        $errors = array_merge($errors, $this->tokenSyntaxErrors($html));
        $errors = array_merge($errors, $this->engine->blockErrors($html));
        [$tokenErrors, $tokenWarnings] = $this->tokenScopeIssues($key, $html);
        $errors = array_merge($errors, $tokenErrors);
        $warnings = array_merge($warnings, $tokenWarnings);
        $errors = array_merge($errors, $this->leftoverErrors($key, $html));

        if (preg_match('/<html[\s>]/i', $html) && ! preg_match('/<\/html>/i', $html)) {
            $errors[] = ['line' => 1, 'message' => 'El HTML abre <html> pero no lo cierra.'];
        }

        foreach ($this->domWarnings($html) as $warning) {
            $warnings[] = $warning;
        }

        if (preg_match_all('/href\s*=\s*["\']http:\/\//i', $html, $matches, PREG_OFFSET_CAPTURE)) {
            foreach (array_slice($matches[0], 0, 5) as $match) {
                $warnings[] = [
                    'line' => $this->engine->lineOf($html, (int) $match[1]),
                    'message' => 'Hay un enlace http://. Usa https:// para que el correo no se marque como inseguro.',
                ];
            }
        }

        if (preg_match_all('/<img\b[^>]*>/i', $html, $matches)) {
            foreach ($matches[0] as $img) {
                if (! preg_match('/\balt\s*=/i', $img)) {
                    $warnings[] = ['line' => 1, 'message' => 'Hay una imagen sin el atributo alt.'];

                    break;
                }
            }
        }

        $missing = array_diff(EmailTemplateCatalog::tokens($key), $this->engine->tokens($html . ' ' . $subject));

        if ($missing !== []) {
            $warnings[] = [
                'line' => 0,
                'message' => 'La plantilla no usa estas variables: ' . implode(', ', $missing) . '.',
            ];
        }

        return ['errors' => $errors, 'warnings' => $warnings];
    }

    /**
     * Render con datos de prueba: si queda alguna marca, la plantilla está rota.
     *
     * @return array<int, array{line: int, message: string}>
     */
    public function leftoverErrors(string $key, string $html): array
    {
        try {
            $rendered = $this->engine->render($html, EmailTemplateVariables::sample());
        } catch (Throwable $exception) {
            return [['line' => 0, 'message' => 'No se pudo renderizar la plantilla: ' . $exception->getMessage()]];
        }

        $errors = [];

        if (str_contains($rendered, '{{') || str_contains($rendered, '}}')) {
            $errors[] = ['line' => 0, 'message' => 'Después de reemplazar las variables quedan marcas {{ }} sin resolver.'];
        }

        return $errors;
    }

    /** @return array<int, string> */
    private function blockedSnippets(string $html): array
    {
        $snippets = [];
        $candidates = ['<script', '<iframe', '<object', '<embed', '<?php', '{!!', '@php', '@endphp', '@if', '@endif', '@foreach', '@endforeach'];

        foreach ($candidates as $candidate) {
            if (stripos($html, $candidate) !== false) {
                $snippets[] = $candidate;
            }
        }

        if (preg_match('/\son[a-z]+\s*=/i', $html, $match)) {
            $snippets[] = trim($match[0]);
        }

        return $snippets;
    }

    /** @return array<int, array{line: int, message: string}> */
    private function tokenSyntaxErrors(string $html): array
    {
        $errors = [];
        $open = substr_count($html, '{{');
        $close = substr_count($html, '}}');

        if ($open !== $close) {
            $errors[] = ['line' => 0, 'message' => "Hay {{ sin cerrar con }} (encontrados: {$open} aperturas y {$close} cierres)."];
        }

        $stripped = preg_replace('/\{\{\s*#?\s*\/?\s*[a-zA-Z0-9_.]+\s*\}\}/', '', $html);

        if (str_contains((string) $stripped, '{{') || str_contains((string) $stripped, '}}')) {
            $offset = strpos((string) $stripped, '{{') ?: strpos((string) $stripped, '}}');

            $errors[] = [
                'line' => $this->engine->lineOf($html, (int) $offset),
                'message' => 'Hay una marca {{ }} con un nombre de variable no válido. Usa solo letras, números, puntos y guion bajo.',
            ];
        }

        return $errors;
    }

    /**
     * Separa los nombres de variable mal escritos (error) de los que existen en
     * el módulo pero no traen datos en este correo (aviso).
     *
     * @return array{0: array<int, array{line: int, message: string}>, 1: array<int, array{line: int, message: string}>}
     */
    private function tokenScopeIssues(string $key, string $html): array
    {
        $allowed = EmailTemplateCatalog::tokens($key);
        $relativeAllowed = EmailTemplateCatalog::loopFields($key);
        $globalTokens = EmailTemplateCatalog::allTokens();
        $globalLoopFields = [];
        $errors = [];
        $warnings = [];

        foreach (EmailTemplateCatalog::keys() as $otherKey) {
            $globalLoopFields = array_merge($globalLoopFields, EmailTemplateCatalog::loopFields($otherKey));
        }

        foreach ($this->engine->tokens($html) as $token) {
            if (in_array($token, $allowed, true)) {
                continue;
            }

            if (! str_contains($token, '.') && in_array($token, $relativeAllowed, true)) {
                continue;
            }

            $line = $this->engine->lineOf($html, (int) strpos($html, $token));

            // Un bloque puede abrirse con el nombre del grupo: {{#comprobante}}
            // se muestra cuando hay datos de ese grupo.
            $isGroupOfAllowed = false;

            foreach ($allowed as $allowedToken) {
                if (str_starts_with($allowedToken, $token . '.')) {
                    $isGroupOfAllowed = true;

                    break;
                }
            }

            if ($isGroupOfAllowed) {
                continue;
            }

            if ($this->existsInModule($token, $globalTokens, $globalLoopFields)) {
                $warnings[] = [
                    'line' => $line,
                    'message' => 'La variable {{' . $token . '}} existe, pero este correo no la usa: saldrá vacía al enviarse. Si la necesitas, agrega ese dato al correo.',
                ];

                continue;
            }

            $errors[] = [
                'line' => $line,
                'message' => 'La variable {{' . $token . '}} no existe. Elige una del panel de variables.',
            ];
        }

        return [$errors, $warnings];
    }

    /**
     * @param  array<int, string>  $globalTokens
     * @param  array<int, string>  $globalLoopFields
     */
    private function existsInModule(string $token, array $globalTokens, array $globalLoopFields): bool
    {
        if (in_array($token, $globalTokens, true)) {
            return true;
        }

        if (! str_contains($token, '.') && in_array($token, $globalLoopFields, true)) {
            return true;
        }

        foreach ($globalTokens as $globalToken) {
            if (str_starts_with($globalToken, $token . '.')) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, array{line: int, message: string}> */
    private function domWarnings(string $html): array
    {
        if (! class_exists(DOMDocument::class)) {
            return [];
        }

        $warnings = [];
        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument();
            $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET);
            $libxmlErrors = libxml_get_errors();
            libxml_clear_errors();
        } catch (Throwable $exception) {
            $warnings[] = ['line' => 0, 'message' => 'No se pudo revisar la estructura del HTML: ' . $exception->getMessage()];
            $libxmlErrors = [];
        } finally {
            libxml_use_internal_errors($previous);
        }

        foreach (array_slice($libxmlErrors, 0, 5) as $error) {
            $message = trim($error->message);

            if ($message === '') {
                continue;
            }

            // Falso positivo: libxml no reconoce las etiquetas HTML5.
            if (preg_match('/^Tag ([a-z0-9]+) invalid$/i', $message, $match)
                && in_array(strtolower($match[1]), self::HTML5_TAGS, true)) {
                continue;
            }

            $warnings[] = ['line' => (int) $error->line, 'message' => 'HTML: ' . $message];
        }

        return $warnings;
    }
}
