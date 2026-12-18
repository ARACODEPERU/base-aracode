<?php

namespace Modules\Emails\Support;

/**
 * Motor mínimo de las plantillas de correo.
 *
 * Solo entiende dos marcas, para que el HTML guardado no pueda ejecutar código:
 *   {{grupo.campo}}                  valor escapado
 *   {{#grupo.lista}} ... {{/grupo.lista}}   repite el bloque con cada elemento
 */
class EmailTemplateEngine
{
    public const MAX_DEPTH = 5;

    /**
     * @param  array<string, mixed>  $data
     */
    public function render(string $html, array $data): string
    {
        $html = $this->renderBlocks($html, $data, 0);

        return $this->renderValues($html, $data);
    }

    /**
     * Rutas usadas en la plantilla (dentro y fuera de bloques).
     *
     * @return array<int, string>
     */
    public function tokens(string $html): array
    {
        $tokens = [];

        if (preg_match_all('/\{\{\s*#?\s*([a-zA-Z0-9_.]+)\s*\}\}/', $html, $matches)) {
            $tokens = $matches[1];
        }

        if (preg_match_all('/\{\{\s*\/\s*([a-zA-Z0-9_.]+)\s*\}\}/', $html, $matches)) {
            $tokens = array_merge($tokens, $matches[1]);
        }

        $tokens = array_values(array_unique($tokens));
        sort($tokens);

        return $tokens;
    }

    /** Bloques sin cerrar o cerrados de más. */
    public function blockErrors(string $html): array
    {
        $errors = [];
        $stack = [];

        if (! preg_match_all('/\{\{\s*(#|\/)\s*([a-zA-Z0-9_.]+)\s*\}\}/', $html, $matches, PREG_SET_ORDER)) {
            return $errors;
        }

        foreach ($matches as $match) {
            $sign = $match[1];
            $path = $match[2];
            $line = $this->lineOf($html, (int) strpos($html, $match[0]));

            if ($sign === '#') {
                $stack[] = [$path, $line];
                continue;
            }

            $open = array_pop($stack);

            if (! $open || $open[0] !== $path) {
                $errors[] = ['line' => $line, 'message' => "El bloque {{/$path}} no tiene su {{#$path}}."];
            }
        }

        foreach ($stack as $open) {
            $errors[] = ['line' => $open[1], 'message' => "Falta cerrar el bloque {{#{$open[0]}}} con {{/{$open[0]}}}."];
        }

        return $errors;
    }

    public function lineOf(string $html, int $offset): int
    {
        if ($offset <= 0) {
            return 1;
        }

        return substr_count(substr($html, 0, $offset), "\n") + 1;
    }

    private function renderBlocks(string $html, array $context, int $depth): string
    {
        if ($depth > self::MAX_DEPTH) {
            return $html;
        }

        $pattern = '/\{\{\s*#\s*([a-zA-Z0-9_.]+)\s*\}\}(.*?)\{\{\s*\/\s*\1\s*\}\}/s';

        return preg_replace_callback($pattern, function (array $match) use ($context, $depth) {
            $value = data_get($context, $match[1]);

            if ($this->isList($value)) {
                $out = '';

                foreach ($value as $item) {
                    $itemContext = array_merge($context, is_array($item) ? $item : (array) $item);
                    $chunk = $this->renderBlocks($match[2], $itemContext, $depth + 1);
                    $out .= $this->renderValues($chunk, $itemContext);
                }

                return $out;
            }

            if (is_array($value) && $value !== []) {
                $sectionContext = array_merge($context, $value);
                $chunk = $this->renderBlocks($match[2], $sectionContext, $depth + 1);

                return $this->renderValues($chunk, $sectionContext);
            }

            if (is_bool($value)) {
                return $value ? $this->renderValues($match[2], $context) : '';
            }

            if ($value === null || $value === '' || $value === [] || $value === 0 || $value === '0') {
                return '';
            }

            return $this->renderValues($match[2], $context);
        }, $html);
    }

    private function isList(mixed $value): bool
    {
        if (is_array($value)) {
            return array_is_list($value);
        }

        return $value instanceof \Traversable;
    }

    private function renderValues(string $html, array $context): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', function (array $match) use ($context) {
            $value = data_get($context, $match[1]);

            if ($value === null) {
                return '';
            }

            if (is_bool($value)) {
                return $value ? '1' : '';
            }

            if (is_array($value) || is_object($value)) {
                return '';
            }

            return e((string) $value);
        }, $html);
    }
}
