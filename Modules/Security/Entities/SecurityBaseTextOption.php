<?php

namespace Modules\Security\Entities;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Casillas legales del bloque F (Configuraciones → Textos base).
 *
 * Cada fila es un check que el formulario público de la negociación muestra al
 * cliente para aceptar un documento legal. Se guarda su texto (con la parte que
 * se enlaza entre corchetes), el enlace del documento y si se muestra o no en
 * la web.
 *
 * El bloque F dejó de ser un texto plano: las tres casillas se editan por
 * separado en la pantalla de Textos base. Cada casilla puede apuntar a un tipo
 * de documento legal del CMS: de ahí sale la versión que se guarda cuando el
 * cliente acepta.
 *
 * Visibilidad, en este orden:
 *  1. `visible` de la casilla: si está apagado, no se ve en ningún lado.
 *  2. `allow_course_config` del bloque F: si está apagado, las tres casillas se
 *     ven en todos los cursos y el check del curso se ignora.
 *  3. La fila del curso (SecurityBaseTextCourse) manda solo si el permiso
 *     anterior está marcado; sin fila, la casilla se muestra.
 */
class SecurityBaseTextOption extends Model
{
    protected $table = 'security_base_text_options';

    /** Tipo de documento legal del CMS que corresponde a cada casilla de fábrica. */
    public const DEFAULT_LEGAL_TYPES = [
        'terminos' => 'terms',
        'devoluciones' => 'refunds',
        'privacidad' => 'privacy',
    ];

    /**
     * Nombre con el que queda la aceptación en la constancia de la negociación
     * (client_data.legal_accepted). Es el que se usa para responder por lo que
     * el cliente aceptó y con qué versión.
     */
    public const ACCEPTANCE_NAMES = [
        'terminos' => 'terms_accepted',
        'devoluciones' => 'refund_accepted',
        'privacidad' => 'privacy_accepted',
    ];

    protected $fillable = [
        'key',
        'label',
        'url',
        'legal_type',
        'visible',
    ];

    protected $casts = [
        'visible' => 'boolean',
    ];

    /**
     * Casillas de fábrica: texto (con el enlace entre corchetes), enlace del
     * documento y visibilidad. Son las tres aceptaciones que ya mostraba el
     * formulario público.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultRows(): array
    {
        return [
            [
                'key' => 'terminos',
                'label' => 'He leído y comprendido los [Términos y Condiciones].',
                'url' => '/terminos-condiciones',
                'legal_type' => self::DEFAULT_LEGAL_TYPES['terminos'],
                'visible' => true,
            ],
            [
                'key' => 'devoluciones',
                'label' => 'He leído y comprendido la [Política de Devoluciones, Reembolsos Transferencias].',
                'url' => 'https://academy.globalcpaperu.com/politicas-de-devolucion',
                'legal_type' => self::DEFAULT_LEGAL_TYPES['devoluciones'],
                'visible' => true,
            ],
            [
                'key' => 'privacidad',
                'label' => 'He leído y comprendido la [Política de Privacidad].',
                'url' => '/politica-privacidad',
                'legal_type' => self::DEFAULT_LEGAL_TYPES['privacidad'],
                'visible' => true,
            ],
        ];
    }

    /**
     * Indica si la tabla ya existe en esta instalación. Sin ella el formulario
     * público sigue mostrándose, solo que sin las casillas legales.
     */
    public static function tableExists(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    /**
     * Casillas ordenadas, en el orden en que se muestran en la ficha. Sin la
     * tabla devuelve una colección vacía.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function ordered()
    {
        if (! self::tableExists()) {
            return new Collection();
        }

        return self::query()->orderBy('id')->get();
    }

    /**
     * Campo del formulario público al que corresponde cada casilla. Es el nombre
     * que viaja al enviar la negociación (accepted_terminos, etc.).
     */
    public static function field(string $key): string
    {
        return 'accepted_'.$key;
    }

    /**
     * Nombre de la aceptación en la constancia guardada (terms_accepted, etc.).
     * Devuelve null si la casilla no tiene nombre de constancia.
     */
    public static function acceptanceName(string $key): ?string
    {
        return self::ACCEPTANCE_NAMES[$key] ?? null;
    }

    /**
     * Documento legal del CMS cuyo tipo alimenta la versión de la casilla.
     */
    public function legalType(): ?string
    {
        $type = trim((string) $this->legal_type);

        return $type !== '' ? $type : null;
    }

    /**
     * Casillas que un curso muestra en la ficha: visibles, con texto y, si el
     * bloque F permite configurarlo, con el check del curso en la unión de sus
     * cursos (basta que uno la muestre; sin fila se muestra).
     *
     * @param  array<int, int|string>  $courseIds
     * @return array<int, array<string, mixed>>
     */
    public static function forNegotiation(array $courseIds = []): array
    {
        $courseIds = array_values(array_unique(array_filter(
            array_map('intval', $courseIds),
            fn (int $id) => $id > 0
        )));

        $filterByCourse = $courseIds !== [] && self::fBlockAllowsCourseConfig();
        $hidden = $filterByCourse ? self::hiddenKeys($courseIds) : [];

        return self::ordered()
            // getAttribute: dentro de la clase, $option->visible leería la
            // propiedad protegida del modelo ($visible de Eloquent) en vez del
            // atributo.
            ->filter(fn (self $option) => (bool) $option->getAttribute('visible') && trim((string) $option->label) !== '')
            ->reject(fn (self $option) => isset($hidden[$option->key]))
            ->map(fn (self $option) => [
                'key' => $option->key,
                'field' => self::field($option->key),
                'label' => (string) $option->label,
                'url' => trim((string) $option->url) ?: null,
                'legal_type' => $option->legalType(),
            ])
            ->values()
            ->all();
    }

    /**
     * Claves ocultas para todos los cursos de la lista: las que tienen fila en
     * alguno de los cursos y ninguna fila marcada (unión).
     *
     * @param  array<int, int>  $courseIds
     * @return array<string, bool>
     */
    private static function hiddenKeys(array $courseIds): array
    {
        $hidden = [];

        if (! SecurityBaseTextCourse::tableExists()) {
            return $hidden;
        }

        foreach (SecurityBaseTextCourse::query()->whereIn('course_id', $courseIds)->get() as $row) {
            $hidden[$row->key] = isset($hidden[$row->key]) ? $hidden[$row->key] : true;

            if ((bool) $row->getAttribute('visible')) {
                $hidden[$row->key] = false;
            }
        }

        return array_filter($hidden, fn (bool $isHidden) => $isHidden);
    }

    /**
     * Permiso del bloque F en Textos base. Si está apagado, el check del curso
     * no aplica y las casillas se ven en todos los cursos.
     */
    private static function fBlockAllowsCourseConfig(): bool
    {
        if (! SecurityBaseText::tableExists()) {
            return true;
        }

        $allow = SecurityBaseText::query()->where('code', 'F')->value('allow_course_config');

        return $allow === null ? true : (bool) $allow;
    }
}
