<?php

namespace Modules\Commercial\Support;

use Modules\Academic\Support\CourseSchedule;
use Modules\Security\Entities\SecurityBaseText;
use Modules\Security\Entities\SecurityBaseTextCourse;

/**
 * Textos base que muestra la ficha publica de la negociacion.
 *
 * Se leen del mantenedor Configuraciones → Textos base y se envian ya
 * resueltos a la vista, sin html: la ficha los pinta como texto plano.
 *
 * Visibilidad, en este orden:
 *  1. Si el bloque esta oculto en Textos base, no se envia.
 *  2. Si el bloque no tiene marcado «Permitir configurar en el curso», se envia
 *     en todos los cursos y el check del curso se ignora.
 *  3. La fila del curso solo manda cuando la negociacion es de un unico curso;
 *     con dos o mas cursos rige solo la configuracion de Textos base.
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
     * @param  array<int, int|string>  $courseIds  Cursos de la negociacion.
     * @return array<string, string>
     */
    public static function forNegotiation(array $courseIds = []): array
    {
        $courseIds = array_values(array_unique(array_filter(
            array_map('intval', $courseIds),
            fn (int $id) => $id > 0
        )));

        // Con dos o mas cursos no hay uno que defina la ficha: manda Textos base.
        $courseId = count($courseIds) === 1 ? $courseIds[0] : null;

        $blocks = SecurityBaseText::ordered()->keyBy('code');
        $texts = [];

        foreach (self::CODES as $code) {
            $block = $blocks->get($code);

            if (! $block || ! (bool) $block->getAttribute('visible')) {
                continue;
            }

            $body = trim((string) $block->body);

            if ($body === '') {
                continue;
            }

            // Sin permiso en Textos base el bloque se ve en todos los cursos.
            if ($courseId !== null
                && (bool) $block->getAttribute('allow_course_config')
                && ! SecurityBaseTextCourse::visibleFor($courseId, $code, true)) {
                continue;
            }

            $texts[$code] = $body;
        }

        return $texts;
    }

    /**
     * Textos de la landing publica de un solo curso. Mismas reglas de
     * visibilidad que la ficha de negociacion: es el mismo curso el que define
     * el check y no hay que unir la configuracion de varios.
     *
     * @return array<string, string>
     */
    public static function forCourse(int $courseId): array
    {
        return self::forNegotiation([$courseId]);
    }

    /**
     * Reemplaza los marcadores del bloque D con los datos del curso.
     *
     * Un curso asincrono no tiene fechas: el bloque completo se reemplaza por su
     * resumen («Curso Asíncrono con 7 clases grabadas»).
     *
     * @param  array{inicio?: ?string, fin?: ?string, sesiones?: ?int, asincrono?: bool, clases?: ?int}  $dates
     */
    public static function fillDates(string $template, array $dates): string
    {
        if (! empty($dates['asincrono'])) {
            return CourseSchedule::asyncLabel($dates['clases'] ?? null) . '.';
        }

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
