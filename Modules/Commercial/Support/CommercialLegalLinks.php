<?php

namespace Modules\Commercial\Support;

use App\Models\Parameter;
use Modules\CMS\Entities\CmsLegalDocument;
use Modules\Security\Entities\SecurityBaseTextOption;

/**
 * Enlaces legales que el formulario publico de una negociacion muestra como checks
 * obligatorios: terminos y condiciones, politica de devoluciones, reembolsos y
 * transferencias, y politica de privacidad.
 *
 * El texto, el enlace y la visibilidad de cada check se editan en
 * Configuraciones > Textos base (bloque F, casillas legales). Aqui solo se
 * resuelven las rutas del propio sitio con el dominio actual y se ofrece la API
 * que usa Comercial > Configuracion para ver y guardar esos enlaces.
 */
class CommercialLegalLinks
{
    /** Parametros legados donde vivian los enlaces antes de las casillas. */
    public const TERMINOS = 'PN00002';

    public const DEVOLUCIONES = 'PN00003';

    public const PRIVACIDAD = 'PN00004';

    /** Clave del formulario (y de la casilla) con el parametro legado que respalda. */
    public const KEYS = [
        'terminos' => self::TERMINOS,
        'devoluciones' => self::DEVOLUCIONES,
        'privacidad' => self::PRIVACIDAD,
    ];

    /** Enlace de fabrica de cada casilla, usado si queda vacia. */
    public const DEFAULTS = [
        'terminos' => '/terminos-condiciones',
        'devoluciones' => 'https://academy.globalcpaperu.com/politicas-de-devolucion',
        'privacidad' => '/politica-privacidad',
    ];

    /** Texto de fabrica de cada casilla, usado si queda vacia. */
    public const DEFAULT_LABELS = [
        'terminos' => 'He leído y comprendido los [Términos y Condiciones].',
        'devoluciones' => 'He leído y comprendido la [Política de Devoluciones, Reembolsos Transferencias].',
        'privacidad' => 'He leído y comprendido la [Política de Privacidad].',
    ];

    /** Tipos del CMS que ya tienen una versión vigente, resueltos una vez por petición. */
    private static ?array $activeTypes = null;

    /**
     * Enlaces listos para enlazar en el formulario.
     *
     * Si el CMS tiene una versión vigente del documento que corresponde a la
     * casilla, el enlace apunta a esa página: así el cliente siempre lee la
     * última versión publicada, aunque el enlace guardado en Textos base sea
     * otro (o una ruta antigua). Sin versión vigente se usa el enlace guardado,
     * resolviendo las rutas del propio sitio a URL absoluta.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $links = [];

        foreach (self::KEYS as $key => $code) {
            $links[$key] = self::publicUrl($key, $code);
        }

        return $links;
    }

    /**
     * Enlace de la casilla: la página del documento vigente en el CMS o, si no
     * hay ninguna publicada, el enlace configurado en Textos base.
     */
    private static function publicUrl(string $key, string $code): string
    {
        $type = SecurityBaseTextOption::DEFAULT_LEGAL_TYPES[$key] ?? null;

        if ($type !== null && self::hasActiveDocument($type)) {
            return route('legal_document_show', ['type' => $type]);
        }

        return self::resolve(self::storedUrl($key, $code));
    }

    /** Indica si el tipo tiene una versión vigente publicada en el CMS. */
    private static function hasActiveDocument(string $type): bool
    {
        if (self::$activeTypes === null) {
            self::$activeTypes = CmsLegalDocument::query()
                ->where('is_active', true)
                ->pluck('type')
                ->flip()
                ->all();
        }

        return array_key_exists($type, self::$activeTypes);
    }

    /**
     * Valor guardado sin resolver, que es lo que se edita en Comercial > Configuracion.
     *
     * @return array<string, string>
     */
    public static function stored(): array
    {
        $values = [];

        foreach (self::KEYS as $key => $code) {
            $values[$key] = self::storedUrl($key, $code);
        }

        return $values;
    }

    /**
     * Guarda los enlaces en las casillas legales (bloque F). Un valor vacio deja
     * otra vez el enlace por defecto.
     *
     * @param  array<string, string|null>  $values
     */
    public static function save(array $values): void
    {
        foreach (self::KEYS as $key => $code) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            $url = trim((string) $values[$key]) ?: self::DEFAULTS[$key];
            $option = SecurityBaseTextOption::tableExists()
                ? SecurityBaseTextOption::query()->where('key', $key)->first()
                : null;

            if ($option) {
                $option->update(['url' => $url]);

                continue;
            }

            // Instalacion sin la tabla de casillas: se mantiene el respaldo en el
            // parametro legado para no perder el enlace.
            Parameter::where('parameter_code', $code)->update(['value_default' => $url]);
        }
    }

    /**
     * Texto visible de cada casilla, el mismo que se muestra en los checks.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];

        // Sin la tabla de casillas se usan los textos de fábrica: la pantalla
        // que muestra los enlaces legales no se rompe.
        $stored = SecurityBaseTextOption::tableExists()
            ? SecurityBaseTextOption::query()->pluck('label', 'key')->all()
            : [];

        foreach (self::KEYS as $key => $code) {
            $label = $stored[$key] ?? null;

            $labels[$key] = trim((string) $label) ?: self::DEFAULT_LABELS[$key];
        }

        return $labels;
    }

    /**
     * Enlace guardado de una casilla; si esta vacio se usa el parametro legado y,
     * al final, el valor de fabrica.
     */
    private static function storedUrl(string $key, string $code): string
    {
        $url = SecurityBaseTextOption::tableExists()
            ? SecurityBaseTextOption::query()->where('key', $key)->value('url')
            : null;

        if (! is_string($url) || trim($url) === '') {
            $url = Parameter::where('parameter_code', $code)->value('value_default');
        }

        return trim((string) $url) ?: self::DEFAULTS[$key];
    }

    private static function resolve(string $value): string
    {
        return preg_match('#^https?://#i', $value) ? $value : url($value);
    }
}
