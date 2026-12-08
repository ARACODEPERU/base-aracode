<?php

namespace Modules\Security\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Visibilidad de un bloque de Textos base dentro de un curso.
 *
 * La fila dice si el bloque (A a F) o una casilla del bloque F se muestra con
 * un curso en la ficha de negociación. Solo manda cuando el bloque tiene
 * marcado «Permitir configurar en el curso» en Configuraciones → Textos base;
 * si ese permiso está apagado, el bloque se ve en todos los cursos y estas
 * filas se ignoran.
 *
 * La configuración de Textos base siempre manda: si el bloque está oculto ahí,
 * no se ve en ningún curso aunque una fila diga que sí.
 */
class SecurityBaseTextCourse extends Model
{
    protected $table = 'security_base_text_courses';

    protected $fillable = [
        'course_id',
        'key',
        'visible',
    ];

    protected $casts = [
        'visible' => 'boolean',
    ];

    /**
     * Si el bloque se muestra con el curso. Una fila marcada gana en la unión
     * de varios cursos; si el curso no tiene fila se usa el valor por defecto
     * (visible), para no cambiar lo que ya se veía.
     */
    public static function tableExists(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    public static function visibleFor(int $courseId, string $key, bool $default = true): bool
    {
        if (! self::tableExists()) {
            return $default;
        }

        $row = self::query()
            ->where('course_id', $courseId)
            ->where('key', $key)
            ->first();

        return $row ? (bool) $row->getAttribute('visible') : $default;
    }

    /**
     * Visibilidad guardada de todos los bloques y casillas de un curso, indexada
     * por clave.
     *
     * @return array<string, bool>
     */
    public static function valuesFor(int $courseId): array
    {
        if (! self::tableExists()) {
            return [];
        }

        return self::query()
            ->where('course_id', $courseId)
            ->pluck('visible', 'key')
            ->map(fn ($visible) => (bool) $visible)
            ->all();
    }

    /**
     * Claves que algún curso de la lista muestra (unión). Una clave con filas en
     * varios cursos se muestra si al menos una la tiene marcada.
     *
     * @param  array<int, int|string>  $courseIds
     * @return array<int, string>
     */
    public static function visibleKeys(array $courseIds): array
    {
        $courseIds = self::normalizeCourseIds($courseIds);

        if ($courseIds === [] || ! self::tableExists()) {
            return [];
        }

        $keys = [];

        foreach (self::query()->whereIn('course_id', $courseIds)->get() as $row) {
            if ((bool) $row->getAttribute('visible')) {
                $keys[$row->key] = (string) $row->key;
            }
        }

        return array_values($keys);
    }

    /**
     * Guarda la visibilidad que envía el formulario de curso. Solo se aceptan
     * las claves que Textos base permite configurar: una clave no permitida se
     * ignora y las que no llegan se dejan como estaban (formulario en caché).
     *
     * @param  array<string, mixed>  $values
     */
    public static function syncFromRequest(int $courseId, array $values): void
    {
        if (! self::tableExists()) {
            return;
        }

        $allowed = SecurityBaseText::courseConfigurableKeys($courseId);

        foreach ($values as $key => $visible) {
            $key = (string) $key;

            if (! array_key_exists($key, $allowed)) {
                continue;
            }

            self::query()->updateOrCreate(
                ['course_id' => $courseId, 'key' => $key],
                ['visible' => filter_var($visible, FILTER_VALIDATE_BOOLEAN)]
            );
        }
    }

    /**
     * @param  array<int, int|string>  $courseIds
     * @return array<int, int>
     */
    private static function normalizeCourseIds(array $courseIds): array
    {
        $ids = array_map('intval', $courseIds);
        $ids = array_filter($ids, fn (int $id) => $id > 0);

        return array_values(array_unique($ids));
    }
}
