<?php

namespace Modules\Academic\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Progreso de un curso calculado solo con los contenidos que hoy existen.
 *
 * Las filas de aca_student_histories siguen apuntando a contenidos que se
 * borraron o reemplazaron (por ejemplo, una videoconferencia Zoom cambiada por
 * un video grabado). Si se cuentan esas filas el avance se infla y el alumno
 * aparece al 100% sin haber revisado el contenido nuevo. Por eso cada consulta
 * cruza el historial contra aca_contents y solo suma los contenidos vigentes y
 * habilitados (los exámenes, is_file = 4, no cuentan para el certificado).
 */
class CourseProgressService
{
    /** Condición SQL de un contenido habilitado: existe y no es examen. */
    public const CONTENIDO_HABILITADO = '(aca_contents.is_file IS NULL OR aca_contents.is_file <> 4)';

    /**
     * Total de contenidos vigentes del curso (sin exámenes).
     */
    public function totalContenidos(int $courseId): int
    {
        return DB::table('aca_contents')
            ->join('aca_themes', 'aca_themes.id', '=', 'aca_contents.theme_id')
            ->join('aca_modules', 'aca_modules.id', '=', 'aca_themes.module_id')
            ->where('aca_modules.course_id', $courseId)
            ->whereRaw(self::CONTENIDO_HABILITADO)
            ->count();
    }

    /**
     * Contenidos vigentes que la persona ya revisó en el curso.
     */
    public function contenidosVistos(int $personId, int $courseId): int
    {
        return (int) $this->contenidosVistosPorCurso($personId, [$courseId])->get($courseId, 0);
    }

    /**
     * Contenidos vigentes vistos, agrupados por curso.
     *
     * @param  array<int, int>  $courseIds
     * @return Collection<int, int> course_id => vistos
     */
    public function contenidosVistosPorCurso(int $personId, array $courseIds): Collection
    {
        if ($courseIds === []) {
            return collect();
        }

        return DB::table('aca_student_histories')
            ->join('aca_contents', 'aca_contents.id', '=', 'aca_student_histories.content_id')
            ->join('aca_themes', 'aca_themes.id', '=', 'aca_contents.theme_id')
            ->join('aca_modules', 'aca_modules.id', '=', 'aca_themes.module_id')
            ->whereIn('aca_modules.course_id', $courseIds)
            ->where('aca_student_histories.person_id', $personId)
            ->whereRaw(self::CONTENIDO_HABILITADO)
            ->groupBy('aca_modules.course_id')
            ->selectRaw('aca_modules.course_id as course_id, COUNT(DISTINCT aca_contents.id) as total')
            ->pluck('total', 'course_id');
    }

    /**
     * Contenidos vigentes vistos, agrupados por tema.
     *
     * @param  array<int, int>  $themeIds
     * @return Collection<int, int> theme_id => vistos
     */
    public function contenidosVistosPorTema(int $personId, array $themeIds): Collection
    {
        if ($themeIds === []) {
            return collect();
        }

        return DB::table('aca_student_histories')
            ->join('aca_contents', 'aca_contents.id', '=', 'aca_student_histories.content_id')
            ->whereIn('aca_contents.theme_id', $themeIds)
            ->where('aca_student_histories.person_id', $personId)
            ->whereRaw(self::CONTENIDO_HABILITADO)
            ->groupBy('aca_contents.theme_id')
            ->selectRaw('aca_contents.theme_id as theme_id, COUNT(DISTINCT aca_contents.id) as total')
            ->pluck('total', 'theme_id');
    }
}
