<?php

namespace Modules\Academic\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Modules\Academic\Entities\AcaCourse;
use Modules\Academic\Entities\AcaCourseLanding;

/**
 * Fechas, duracion y sesiones del curso que acompanan a la landing.
 *
 * La duracion se calcula con la fecha de fin menos la fecha de inicio: menos de
 * un mes se muestra en dias y de un mes a mas, en meses. Es el mismo texto que
 * aparece en la linea de datos del hero y en la pregunta fija
 * «¿Cuanto dura el programa?» de las preguntas frecuentes, para que las dos
 * partes de la landing nunca digan cosas distintas.
 */
class CourseSchedule
{
    /** Pregunta fija de las preguntas frecuentes: su respuesta se calcula, no se guarda. */
    public const DURATION_QUESTION = '¿Cuánto dura el programa?';

    /**
     * Inicio del curso (course_day / course_month / course_year).
     */
    public static function start(?AcaCourse $course): ?Carbon
    {
        if (! $course
            || ! filled($course->course_year)
            || ! filled($course->course_month)
            || ! filled($course->course_day)) {
            return null;
        }

        try {
            return Carbon::createFromDate(
                (int) $course->course_year,
                (int) $course->course_month,
                (int) $course->course_day
            )->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Fecha de fin del curso (course_end_date).
     */
    public static function end(?AcaCourse $course): ?Carbon
    {
        return $course && $course->course_end_date
            ? Carbon::parse($course->course_end_date)->startOfDay()
            : null;
    }

    /**
     * Numero de sesiones en vivo del curso.
     */
    public static function sessions(?AcaCourse $course): ?int
    {
        return $course && $course->sessions_count !== null ? (int) $course->sessions_count : null;
    }

    /**
     * Curso asincrono: se dicta con clases grabadas, sin sesiones en vivo ni
     * fechas de calendario.
     */
    public static function isAsync(?AcaCourse $course): bool
    {
        return (bool) ($course?->is_async);
    }

    /**
     * Clases grabadas de un curso asincrono (se guardan en sessions_count).
     */
    public static function classes(?AcaCourse $course): ?int
    {
        return $course && $course->sessions_count !== null ? (int) $course->sessions_count : null;
    }

    /**
     * Resumen de un curso asincrono: «Curso Asíncrono con 7 clases grabadas».
     * Es el texto que reemplaza a las fechas y a las sesiones en vivo tanto en la
     * landing como en la ficha de negociacion.
     */
    public static function asyncLabel(?int $classes): string
    {
        if ($classes === null || $classes <= 0) {
            return 'Curso Asíncrono con clases grabadas';
        }

        return 'Curso Asíncrono con ' . $classes . ($classes === 1 ? ' clase grabada' : ' clases grabadas');
    }

    /**
     * Duracion legible entre dos fechas: «16 días», «1 mes», «2 meses». Sin
     * fecha de fin no hay duracion.
     */
    public static function duration(?CarbonInterface $start, ?CarbonInterface $end): ?string
    {
        if (! $start || ! $end) {
            return null;
        }

        $months = (int) $start->diffInMonths($end);

        if ($months >= 1) {
            return $months === 1 ? '1 mes' : $months . ' meses';
        }

        $days = max(1, (int) round($start->diffInDays($end)) + 1);

        return $days === 1 ? '1 día' : $days . ' días';
    }

    /**
     * Respuesta de la pregunta fija: «9 sesiones en vivo, 2 meses.» En un curso
     * asincrono: «Curso Asíncrono con 7 clases grabadas.»
     */
    public static function durationAnswer(?int $sessions, ?string $duration, bool $async = false): ?string
    {
        if ($async) {
            return self::asyncLabel($sessions) . '.';
        }

        $parts = [];

        if ($sessions !== null && $sessions > 0) {
            $parts[] = $sessions === 1 ? '1 sesión en vivo' : $sessions . ' sesiones en vivo';
        }

        if (filled($duration)) {
            $parts[] = $duration;
        }

        return $parts === [] ? null : implode(', ', $parts) . '.';
    }

    /**
     * Copia las fechas del curso a su landing (si existe) para que ambas
     * pantallas muestren siempre el mismo calendario.
     */
    public static function syncLandingFromCourse(AcaCourse $course): void
    {
        $landing = AcaCourseLanding::where('course_id', $course->getKey())->first();

        if (! $landing) {
            return;
        }

        $start = self::start($course);
        $end = self::end($course);
        $duration = null;

        if ($start && $end) {
            $days = (int) $start->diffInDays($end) + 1;
            $duration = $days > 0 ? $days : null;
        }

        $landing->fill([
            'banner_start_date' => $start?->format('Y-m-d'),
            'banner_end_date' => $end?->format('Y-m-d'),
            'banner_duration' => $duration,
        ]);

        if ($landing->isDirty(['banner_start_date', 'banner_end_date', 'banner_duration'])) {
            $landing->saveQuietly();
        }
    }

    /**
     * Copia las fechas de la landing al curso para mantener ambos lados
     * sincronizados cuando se guarda la configuración de la landing.
     */
    public static function syncCourseFromLanding(AcaCourseLanding $landing): void
    {
        $course = AcaCourse::find($landing->course_id);

        if (! $course || (! $landing->banner_start_date && ! $landing->banner_end_date)) {
            return;
        }

        if ($landing->banner_start_date) {
            $start = Carbon::parse($landing->banner_start_date);
            $course->course_day = $start->format('d');
            $course->course_month = $start->format('m');
            $course->course_year = $start->format('Y');
        }

        // Un curso asincrono no tiene fecha de fin.
        if (! $course->is_async) {
            $course->course_end_date = $landing->banner_end_date
                ? Carbon::parse($landing->banner_end_date)->format('Y-m-d')
                : null;
        }

        if ($course->isDirty()) {
            $course->saveQuietly();
        }
    }

    /**
     * Fechas, sesiones y duracion de una landing.
     *
     * El bloque de fechas (textos base D) usa las fechas del curso con año. La
     * linea de datos del hero usa el inicio del banner de la landing y, si no
     * tiene, el del curso; el fin es el del curso y, si no tiene, el del banner.
     *
     * @return array{inicio: ?string, inicio_meta: ?string, fin: ?string, fin_meta: ?string, sesiones: ?int, duracion: ?string, asincrono: bool, clases: ?int, resumen: ?string}
     */
    public static function forLanding(?AcaCourseLanding $landing): array
    {
        $dates = [
            'inicio' => null,
            'inicio_meta' => null,
            'fin' => null,
            'fin_meta' => null,
            'sesiones' => null,
            'duracion' => null,
            // Curso asincrono: sin fechas; se muestra «Curso Asíncrono con N clases grabadas».
            'asincrono' => false,
            'clases' => null,
            'resumen' => null,
        ];

        $course = $landing?->course;

        if (! $landing || ! $course) {
            return $dates;
        }

        if (self::isAsync($course)) {
            $dates['asincrono'] = true;
            $dates['clases'] = self::classes($course);
            $dates['resumen'] = self::asyncLabel($dates['clases']);

            return $dates;
        }

        $courseStart = self::start($course);
        $courseEnd = self::end($course);
        $bannerStart = $landing->banner_start_date
            ? Carbon::parse($landing->banner_start_date)->startOfDay()
            : null;
        $bannerEnd = $landing->banner_end_date
            ? Carbon::parse($landing->banner_end_date)->startOfDay()
            : null;

        $dates['inicio'] = $courseStart?->locale('es')->translatedFormat('j \d\e F \d\e Y');
        $dates['fin'] = $courseEnd?->locale('es')->translatedFormat('j \d\e F \d\e Y');

        $metaStart = $bannerStart ?? $courseStart;
        $metaEnd = $courseEnd ?? $bannerEnd;

        $dates['inicio_meta'] = $metaStart?->locale('es')->isoFormat('D [de] MMMM');

        if ($metaEnd) {
            // El año solo se agrega cuando el fin cae en un año distinto al del inicio.
            $sameYear = $metaStart && (int) $metaStart->year === (int) $metaEnd->year;

            $dates['fin_meta'] = $metaEnd->locale('es')
                ->isoFormat($sameYear ? 'D [de] MMMM' : 'D [de] MMMM [de] Y');
        }

        $dates['sesiones'] = self::sessions($course);
        $dates['duracion'] = self::duration($metaStart, $metaEnd);

        return $dates;
    }
}
