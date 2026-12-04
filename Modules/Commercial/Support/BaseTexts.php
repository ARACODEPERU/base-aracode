<?php

namespace Modules\Commercial\Support;

use Modules\Security\Entities\SecurityBaseText;

/**
 * Textos base que muestra la ficha publica de la negociacion.
 *
 * Se leen del mantenedor Configuraciones → Textos base y se envian ya
 * resueltos a la vista, sin html: la ficha los pinta como texto plano.
 *
 * El bloque D usa los marcadores {inicio}, {fin} y {sesiones}; si el curso no
 * tiene el dato, el marcador se reemplaza por "por confirmar" para que el
 * cliente no vea una llave suelta.
 */
class BaseTexts
{
    /** Texto que reemplaza a un dato que el curso todavia no tiene. */
    public const PENDING = 'por confirmar';

    /**
     * Codigos de texto que se envian a la ficha, en el orden en que se muestran.
     * El bloque F no viaja aqui: son las casillas legales, que se leen desde
     * SecurityBaseTextOption con su texto, enlace y visibilidad.
     */
    public const CODES = ['A', 'B', 'C', 'D', 'E'];

    /**
     * Textos cargados, indexados por codigo. Los bloques vacios no viajan.
     *
     * @return array<string, string>
     */
    public static function forNegotiation(): array
    {
        $bodies = SecurityBaseText::query()->pluck('body', 'code');

        $texts = [];

        foreach (self::CODES as $code) {
            $body = trim((string) ($bodies[$code] ?? ''));

            if ($body !== '') {
                $texts[$code] = $body;
            }
        }

        return $texts;
    }

    /**
     * Reemplaza los marcadores del bloque D con los datos del curso.
     *
     * @param  array{inicio: ?string, fin: ?string, sesiones: ?int}  $dates
     */
    public static function fillDates(string $template, array $dates): string
    {
        return str_replace(
            ['{inicio}', '{fin}', '{sesiones}'],
            [
                ($dates['inicio'] ?? null) ?: self::PENDING,
                ($dates['fin'] ?? null) ?: self::PENDING,
                ($dates['sesiones'] ?? null) !== null ? (string) $dates['sesiones'] : self::PENDING,
            ],
            $template
        );
    }
}
