<?php

namespace App\Support;

use App\Models\Parameter;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Enlace de WhatsApp del botón "Necesito Ayuda/Soporte" del alumno
|--------------------------------------------------------------------------
|
| El enlace se guarda en un parámetro del sistema con prefijo PE (PE-00001,
| PE-00002...). La migración crea el parámetro con el siguiente número libre.
| Si el parámetro no existe, está vacío o no es un enlace http(s) válido, la
| vista del alumno no muestra el botón.
|
*/

class SupportWhatsapp
{
    /** Descripción con la que se identifica el parámetro de soporte. */
    public const DESCRIPTION = 'Enlace de WhatsApp para el botón "Necesito Ayuda/Soporte" de la vista del alumno';

    /** Prefijo de los códigos de este grupo de parámetros. */
    public const PREFIX = 'PE-';

    /** Primer código cuando todavía no existe ningún parámetro PE. */
    public const FIRST_CODE = 'PE-00001';

    /**
     * Enlace de WhatsApp configurado, o null si falta o no es válido.
     */
    public static function url(): ?string
    {
        try {
            if (! Schema::hasTable('parameters')) {
                return null;
            }

            $parametros = Parameter::query()
                ->where('parameter_code', 'like', self::PREFIX . '%')
                ->orderBy('id')
                ->get();

            if ($parametros->isEmpty()) {
                return null;
            }

            $parametro = $parametros->firstWhere('description', self::DESCRIPTION)
                ?? $parametros->first(fn ($fila) => mb_strpos(mb_strtolower((string) $fila->description), 'soporte') !== false)
                ?? $parametros->first();

            return self::normalizar((string) ($parametro?->value_default ?? ''));
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Devuelve el enlace si es http(s), o null si está vacío o no sirve.
     */
    public static function normalizar(?string $valor): ?string
    {
        $url = trim((string) $valor);

        if ($url === '') {
            return null;
        }

        // Aceptar enlaces sin esquema, como "wa.me/51967052506".
        if (! preg_match('#^https?://#i', $url)) {
            if (preg_match('#^(wa\.me|api\.whatsapp\.com|www\.whatsapp\.com|whatsapp\.com)/#i', $url)) {
                $url = 'https://' . $url;
            } else {
                return null;
            }
        }

        $esquema = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($esquema, ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }
}
