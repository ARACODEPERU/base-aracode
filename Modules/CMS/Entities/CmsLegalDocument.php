<?php

namespace Modules\CMS\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Versión de un documento legal publicado en la web.
 *
 * `type` identifica el documento (términos, devoluciones, privacidad,
 * cookies, aviso legal o libro de reclamaciones) y `version` es consecutivo
 * dentro de ese tipo. Solo una fila por tipo puede
 * tener `is_active = true`: es la que se muestra en la web y la que se usa
 * para los enlaces de aceptación.
 */
class CmsLegalDocument extends Model
{
    protected $table = 'cms_legal_documents';

    public const TYPE_TERMS = 'terms';

    public const TYPE_REFUNDS = 'refunds';

    public const TYPE_PRIVACY = 'privacy';

    public const TYPE_COOKIES = 'cookies';

    public const TYPE_LEGAL_NOTICE = 'legal_notice';

    public const TYPE_COMPLAINTS_BOOK = 'complaints_book';

    /**
     * Documentos de aceptación que el cliente puede revisar y aceptar.
     *
     * El tipo se guarda como texto libre en la tabla, por lo que agregar uno
     * nuevo solo requiere sumarlo aquí: el mantenedor, las pestañas y las
     * validaciones se alimentan de este arreglo.
     */
    public const TYPES = [
        self::TYPE_TERMS => 'Términos y Condiciones',
        self::TYPE_REFUNDS => 'Política de Devoluciones, Reembolsos y Transferencias',
        self::TYPE_PRIVACY => 'Política de Privacidad',
        self::TYPE_COOKIES => 'Política de Cookies',
        self::TYPE_LEGAL_NOTICE => 'Aviso Legal',
        self::TYPE_COMPLAINTS_BOOK => 'Libro de Reclamaciones',
    ];

    /**
     * Bloques con los que se arma la página del documento.
     *
     * El orden del arreglo es el orden en que se muestran en la web y cada
     * bloque guarda solo los campos que usa, para que el JSON quede legible.
     */
    public const SECTION_KINDS = [
        'hero' => [
            'label' => 'Cabecera',
            'description' => 'Título, subtítulo y bajada de la página.',
        ],
        'highlights' => [
            'label' => 'Información clave',
            'description' => 'Cifras o datos destacados en tarjetas.',
        ],
        'legal_sections' => [
            'label' => 'Secciones numeradas',
            'description' => 'Cláusulas numeradas con su texto y el índice lateral.',
        ],
        'notice' => [
            'label' => 'Aviso destacado',
            'description' => 'Recuadro para advertir algo importante.',
        ],
        'rich_text' => [
            'label' => 'Texto libre',
            'description' => 'Bloque de contenido con el editor.',
        ],
        'cards' => [
            'label' => 'Tarjetas',
            'description' => 'Cuadrícula de tarjetas con título, texto y enlace.',
        ],
        'contact' => [
            'label' => 'Contacto',
            'description' => 'Canales de contacto con su enlace.',
        ],
        'cta' => [
            'label' => 'Llamado a la acción',
            'description' => 'Banner final con botón.',
        ],
    ];

    /** Colores de acento disponibles para la página pública. */
    public const ACCENTS = [
        'blue' => 'Azul',
        'indigo' => 'Índigo',
        'emerald' => 'Verde',
        'violet' => 'Violeta',
        'rose' => 'Rosa',
        'amber' => 'Ámbar',
    ];

    /** Apariencia por defecto de una página legal. */
    public const DEFAULT_DESIGN = [
        'accent' => 'blue',
        'show_index' => true,
        'hero_image' => null,
    ];

    protected $fillable = [
        'type',
        'version',
        'title',
        'content',
        'sections',
        'design',
        'effective_from',
        'is_active',
        'published_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sections' => 'array',
        'design' => 'array',
        'version' => 'integer',
        'effective_from' => 'date',
        'published_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /** Usuario que registró la versión. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Usuario que hizo la última edición o publicación. */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Estructura inicial de una página nueva.
     *
     * Solo trae los bloques mínimos para empezar a escribir: la cabecera y
     * una sección numerada vacía. El resto de bloques se agregan a demanda.
     */
    public static function defaultSections(string $type = self::TYPE_TERMS): array
    {
        return [
            [
                'kind' => 'hero',
                'visible' => true,
                'eyebrow' => self::TYPES[$type] ?? 'Documento legal',
                'title' => '',
                'date_text' => '',
                'body' => '',
            ],
            [
                'kind' => 'legal_sections',
                'visible' => true,
                'title' => '',
                'body' => '',
                'items' => [
                    ['title' => '', 'body' => ''],
                ],
            ],
        ];
    }

    /**
     * Limpia las secciones que llegan del formulario: descarta bloques y
     * campos desconocidos y deja solo lo que la vista sabe dibujar.
     */
    public static function normalizeSections(array $sections): array
    {
        $limpias = [];

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $kind = (string) ($section['kind'] ?? '');

            if (! array_key_exists($kind, self::SECTION_KINDS)) {
                continue;
            }

            $limpia = [
                'kind' => $kind,
                'visible' => (bool) ($section['visible'] ?? true),
                'title' => trim((string) ($section['title'] ?? '')),
                'body' => (string) ($section['body'] ?? ''),
            ];

            if ($kind === 'hero') {
                $limpia['eyebrow'] = trim((string) ($section['eyebrow'] ?? ''));
                // Línea de fecha escrita a mano; si queda vacía la vista usa
                // la fecha de vigencia del documento.
                $limpia['date_text'] = trim((string) ($section['date_text'] ?? ''));
            }

            if ($kind === 'notice') {
                $tono = (string) ($section['tone'] ?? 'info');
                $limpia['tone'] = in_array($tono, ['info', 'warning', 'success'], true) ? $tono : 'info';
            }

            if ($kind === 'cta') {
                $limpia['button_text'] = trim((string) ($section['button_text'] ?? ''));
                $limpia['button_link'] = trim((string) ($section['button_link'] ?? ''));
            }

            if (in_array($kind, ['highlights', 'legal_sections', 'cards', 'contact'], true)) {
                $limpia['items'] = [];

                foreach ((array) ($section['items'] ?? []) as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $limpia['items'][] = array_filter([
                        'title' => trim((string) ($item['title'] ?? '')),
                        'body' => (string) ($item['body'] ?? ''),
                        'value' => trim((string) ($item['value'] ?? '')),
                        'label' => trim((string) ($item['label'] ?? '')),
                        'link' => trim((string) ($item['link'] ?? '')),
                    ], fn ($valor) => $valor !== '');
                }
            }

            $limpias[] = $limpia;
        }

        return $limpias;
    }

    /**
     * HTML plano de las secciones, para `content` y para las vistas o
     * enlaces que todavía esperan un único bloque de contenido.
     */
    public static function htmlFromSections(array $sections): string
    {
        $partes = [];

        foreach ($sections as $section) {
            $kind = $section['kind'] ?? '';
            $title = trim((string) ($section['title'] ?? ''));
            $body = trim((string) ($section['body'] ?? ''));

            if ($title !== '' && in_array($kind, ['legal_sections', 'cards', 'rich_text'], true)) {
                $partes[] = '<h2>' . e($title) . '</h2>';
            }

            if ($body !== '') {
                $partes[] = $body;
            }

            foreach ((array) ($section['items'] ?? []) as $item) {
                $itemTitle = trim((string) ($item['title'] ?? ''));
                $itemBody = trim((string) ($item['body'] ?? ''));

                if ($itemTitle !== '') {
                    $partes[] = '<h3>' . e($itemTitle) . '</h3>';
                }

                if ($itemBody !== '') {
                    $partes[] = $itemBody;
                }
            }
        }

        return implode("\n", $partes);
    }

    /** Secciones visibles, con respaldo para versiones antiguas sin bloques. */
    public function displaySections(): array
    {
        $sections = is_array($this->sections) ? $this->sections : [];

        if ($sections === []) {
            $sections = [[
                'kind' => 'rich_text',
                'visible' => true,
                'title' => '',
                'body' => (string) $this->content,
            ]];
        }

        return array_values(array_filter($sections, fn ($section) => ($section['visible'] ?? true) !== false));
    }

    /** Apariencia de la página con los valores por defecto aplicados. */
    public function displayDesign(): array
    {
        return array_merge(self::DEFAULT_DESIGN, is_array($this->design) ? $this->design : []);
    }

    /**
     * Documentos que el cliente acepta antes de pagar un curso, con la página
     * fija de respaldo de cada uno si el CMS no tuviera versión publicada.
     */
    public const CHECKOUT_FALLBACKS = [
        self::TYPE_TERMS => 'terms_main',
        self::TYPE_REFUNDS => 'politicas_devoluciones',
        self::TYPE_PRIVACY => 'politicas_privacidad',
    ];

    /** Versión vigente publicada de un tipo de documento, si existe. */
    public static function activeVersion(string $type): ?self
    {
        return static::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->first();
    }

    /**
     * URL pública de la versión vigente de un documento legal.
     *
     * Si el tipo tiene una versión publicada se enlaza a la página del CMS
     * (siempre la última); si no, se usa la página fija del sitio indicada en
     * `$fallbackRoute`.
     */
    public static function publicUrl(string $type, string $fallbackRoute): string
    {
        return static::activeVersion($type)
            ? route('legal_document_show', ['type' => $type])
            : route($fallbackRoute);
    }

    /**
     * Casillas de aceptación del checkout: términos, devoluciones y privacidad.
     *
     * Cada entrada trae el enlace a la última versión publicada y el número de
     * esa versión, para que el cliente sepa qué está aceptando.
     *
     * @return array<int, array{key: string, label: string, article: string, url: string, version: int|null}>
     */
    public static function checkoutDocuments(): array
    {
        $documents = [];

        foreach (self::CHECKOUT_FALLBACKS as $type => $fallbackRoute) {
            $active = static::activeVersion($type);

            $documents[] = [
                'key' => $type,
                'label' => self::TYPES[$type],
                'article' => $type === self::TYPE_TERMS ? 'los' : 'la',
                'url' => $active
                    ? route('legal_document_show', ['type' => $type])
                    : route($fallbackRoute),
                'version' => $active?->version,
            ];
        }

        return $documents;
    }

    /** Siguiente número de versión para un tipo de documento. */
    public static function nextVersion(string $type): int
    {
        return ((int) static::where('type', $type)->max('version')) + 1;
    }

    /**
     * Deja esta versión como la única vigente de su tipo.
     *
     * Se hace en una transacción para que nunca queden dos activas ni ninguna
     * activa si la operación falla a medias.
     */
    public function activate(): void
    {
        DB::transaction(function () {
            static::where('type', $this->type)
                ->whereKeyNot($this->getKey())
                ->update([
                    'is_active' => false,
                    'updated_by' => Auth::id(),
                ]);

            $this->is_active = true;
            $this->published_at = now();
            $this->updated_by = Auth::id();
            $this->save();
        });
    }
}
