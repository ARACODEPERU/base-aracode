<?php

namespace Modules\Security\Entities;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Texto base editable desde Configuraciones → Textos base.
 *
 * Los bloques se reutilizan en varias pantallas comerciales:
 *  A  titular de la empresa que presta el servicio (landings y negociación).
 *  B  vigencia del acceso (cursos, ficha de negociación y carrito).
 *  C  texto ACCA (ficha de negociación).
 *  D  fechas del curso (ficha de negociación). Usa los marcadores {inicio},
 *     {fin} y {sesiones}, que se reemplazan con los datos del curso asociado.
 *  E  texto ACCA (ficha de negociación).
 *  F  ya no es un texto: las casillas legales se editan y guardan en
 *     SecurityBaseTextOption (texto, enlace y visibilidad de cada check).
 *
 * Visibilidad, en este orden:
 *  1. `visible`: si está apagado, el bloque no se ve en ningún lado.
 *  2. `allow_course_config`: si está apagado, el bloque se ve en todos los
 *     cursos y el check del curso se ignora. En el bloque F gobierna sus tres
 *     casillas legales.
 *  3. La fila del curso (SecurityBaseTextCourse) solo manda cuando el permiso
 *     anterior está marcado.
 *
 * Un bloque sin `body` no se muestra en pantalla: así C y E quedan ocultos
 * hasta que el negocio escriba su texto.
 */
class SecurityBaseText extends Model
{
    protected $table = 'security_base_texts';

    protected $fillable = [
        'code',
        'name',
        'place',
        'body',
        'visible',
        'allow_course_config',
    ];

    protected $casts = [
        'visible' => 'boolean',
        'allow_course_config' => 'boolean',
    ];

    /**
     * Filas de fábrica con las que se crea la tabla. Los textos A, B, D y F se
     * copian tal cual los definió el negocio; C y E quedan vacíos a propósito.
     *
     * @return array<int, array<string, string|null>>
     */
    public static function defaultRows(): array
    {
        return [
            [
                'code' => 'A',
                'name' => 'Titular',
                'place' => 'Landings de cursos y detalle de la negociación',
                'body' => 'CPA Academy es el nombre comercial que utiliza GLOBAL CPA BUSINESS SCHOOL S.A.C., con RUC 20613668323 y domicilio en Jr. Pedro Conde N.° 514, Of. 204, Lince, Lima, Perú. Esta empresa es la que presta el servicio que estás contratando y la que emite tu comprobante de pago.',
            ],
            [
                'code' => 'B',
                'name' => 'Vigencia del acceso',
                'place' => 'Cursos, ficha de negociación y carrito',
                'body' => 'Los materiales y las grabaciones de todas las clases no tienen fecha de vencimiento. El acceso se mantiene activo mientras no tengas cuotas vencidas pendientes de pago; si las tuvieras, se suspende temporalmente y se reactiva al regularizar el pago.',
            ],
            [
                'code' => 'C',
                'name' => null,
                'place' => 'Ficha de negociación',
                'body' => null,
            ],
            [
                'code' => 'D',
                'name' => 'Fechas',
                'place' => 'Ficha de negociación',
                'body' => 'Inicio: {inicio} · Fin: {fin} · {sesiones} sesiones en vivo.',
            ],
            [
                'code' => 'E',
                'name' => null,
                'place' => 'Ficha de negociación',
                'body' => null,
            ],
            // El bloque F son las casillas legales: no tiene texto plano, su
            // contenido vive en SecurityBaseTextOption. La fila se mantiene para
            // que la migración que ya la sembró siga siendo válida.
            [
                'code' => 'F',
                'name' => 'Casillas',
                'place' => 'Ficha de negociación y carrito',
                'body' => null,
            ],
        ];
    }

    /**
     * Textos de fábrica indexados por código, para mostrarlos como referencia
     * en la pantalla.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (self::defaultRows() as $row) {
            $body = trim((string) ($row['body'] ?? ''));

            if ($body !== '') {
                $defaults[$row['code']] = $body;
            }
        }

        return $defaults;
    }

    /**
     * Indica si la tabla ya existe en esta instalación. En bases donde todavía
     * no se ejecutaron las migraciones de Textos base la web pública sigue
     * funcionando: los bloques simplemente no se muestran.
     */
    public static function tableExists(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    /**
     * Bloques ordenados por código. Sin la tabla devuelve una colección vacía
     * para no romper la pantalla que los muestra.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function ordered()
    {
        if (! self::tableExists()) {
            return new Collection();
        }

        return self::query()->orderBy('code')->get();
    }

    /**
     * Nombres de los bloques indexados por código. Sin la tabla devuelve una
     * lista vacía y quien la use cae en su texto por defecto.
     *
     * @param  array<int, string>  $codes
     * @return array<string, string|null>
     */
    public static function namesFor(array $codes): array
    {
        if ($codes === [] || ! self::tableExists()) {
            return [];
        }

        return self::query()
            ->whereIn('code', $codes)
            ->pluck('name', 'code')
            ->all();
    }

    /**
     * Claves que el formulario de curso puede configurar: bloques A a E con
     * texto y permiso marcado, más las casillas del bloque F cuando el permiso
     * del bloque está marcado. Las ocultas en Textos base no se configuran.
     *
     * @return array<string, string>
     */
    public static function courseConfigurableKeys(?int $courseId = null): array
    {
        $keys = [];

        foreach (self::courseSettings($courseId)['blocks'] as $block) {
            if ($block['code'] !== 'F' && $block['editable']) {
                $keys[$block['code']] = $block['code'];
            }
        }

        foreach (self::courseSettings($courseId)['options'] as $option) {
            if ($option['editable']) {
                $keys[$option['key']] = $option['key'];
            }
        }

        return $keys;
    }

    /**
     * Configuración que ve el formulario de curso: cada bloque A a F y cada
     * casilla del bloque F con su estado maestro, si se puede configurar en el
     * curso, el valor guardado para ese curso y la nota que explica por qué no
     * se puede editar.
     *
     * @return array{blocks: array<int, array<string, mixed>>, options: array<int, array<string, mixed>>, f: array<string, mixed>}
     */
    public static function courseSettings(?int $courseId = null): array
    {
        $blocks = self::ordered();
        $values = $courseId ? SecurityBaseTextCourse::valuesFor($courseId) : [];
        $fBlock = $blocks->firstWhere('code', 'F');
        $settings = ['blocks' => [], 'options' => [], 'f' => []];

        foreach ($blocks as $block) {
            // El bloque F se arma con sus casillas, no con el texto del bloque.
            if ($block->code === 'F') {
                continue;
            }

            $text = trim((string) $block->body);
            $master = (bool) $block->getAttribute('visible');
            $allow = (bool) $block->getAttribute('allow_course_config');
            $editable = $master && $text !== '' && $allow;

            $settings['blocks'][] = [
                'code' => $block->code,
                'name' => $block->name,
                'place' => $block->place,
                'visible' => $master,
                'allow_course_config' => $allow,
                'has_text' => $text !== '',
                'value' => $editable ? ($values[$block->code] ?? true) : ($master && $text !== '' && ! $allow),
                'editable' => $editable,
                'note' => self::noteFor($master, $text !== '', $allow, $text !== '' && ! $allow && $master),
            ];
        }

        $fAllow = $fBlock ? (bool) $fBlock->getAttribute('allow_course_config') : true;

        $settings['f'] = [
            'visible' => $fBlock ? (bool) $fBlock->getAttribute('visible') : true,
            'allow_course_config' => $fAllow,
        ];

        foreach (SecurityBaseTextOption::ordered() as $option) {
            $label = trim((string) $option->label);
            $master = (bool) $option->getAttribute('visible');
            $editable = $master && $label !== '' && $fAllow;

            $settings['options'][] = [
                'key' => $option->key,
                'label' => $label,
                'visible' => $master,
                'allow_course_config' => $fAllow,
                'has_text' => $label !== '',
                'value' => $editable ? ($values[$option->key] ?? true) : ($master && $label !== '' && ! $fAllow),
                'editable' => $editable,
                'note' => self::noteFor($master, $label !== '', $fAllow, $master && $label !== ''),
            ];
        }

        return $settings;
    }

    /**
     * Motivo por el que un bloque no se puede configurar en el curso, o null si
     * sí se puede. Las claves coinciden con las del panel de curso.
     */
    private static function noteFor(bool $master, bool $hasText, bool $allow, bool $visibleEverywhere): ?string
    {
        if (! $hasText) {
            return 'sin_texto';
        }

        if (! $master) {
            return 'oculto';
        }

        if (! $allow) {
            return 'todos';
        }

        return null;
    }
}
