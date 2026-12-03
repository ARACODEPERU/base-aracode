<?php

namespace Modules\CMS\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Parameter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\CMS\Entities\CmsLegalDocument;

/**
 * Mantenedor de los documentos legales del sitio web.
 *
 * Cada tipo (términos, devoluciones, privacidad, cookies, aviso legal y
 * libro de reclamaciones) guarda sus propias
 * versiones. Publicar una versión desactiva la anterior del mismo tipo, de
 * modo que la web solo tenga una vigente por documento.
 */
class CmsLegalDocumentController extends Controller
{
    private const REGISTROS_POR_PAGINA = 15;

    public function index(Request $request)
    {
        $type = $this->tipoSolicitado($request->query('type'));

        $documents = CmsLegalDocument::query()
            ->where('type', $type)
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('title', 'like', '%' . trim((string) $request->input('search')) . '%');
            })
            ->with(['creator:id,name', 'editor:id,name'])
            ->orderByDesc('effective_from')
            ->orderByDesc('version')
            ->paginate(self::REGISTROS_POR_PAGINA)
            ->withQueryString();

        $counts = [];
        $activeVersions = [];

        foreach (array_keys(CmsLegalDocument::TYPES) as $key) {
            $counts[$key] = CmsLegalDocument::where('type', $key)->count();
            $activeVersions[$key] = CmsLegalDocument::where('type', $key)
                ->where('is_active', true)
                ->first(['id', 'version', 'title', 'effective_from', 'published_at']);
        }

        return Inertia::render('CMS::LegalDocuments/List', [
            'documents' => $documents,
            'filters' => $request->all(['type', 'search']),
            'selectedType' => $type,
            'types' => CmsLegalDocument::TYPES,
            'counts' => $counts,
            'activeVersions' => $activeVersions,
        ]);
    }

    public function create(Request $request)
    {
        $type = $this->tipoSolicitado($request->query('type'));

        // Siguiente número por tipo, para que el formulario lo muestre al
        // cambiar de documento antes de guardar.
        $nextVersions = [];

        foreach (array_keys(CmsLegalDocument::TYPES) as $key) {
            $nextVersions[$key] = CmsLegalDocument::nextVersion($key);
        }

        return Inertia::render('CMS::LegalDocuments/Create', array_merge([
            'types' => CmsLegalDocument::TYPES,
            'selectedType' => $type,
            'nextVersions' => $nextVersions,
            'canPublish' => (bool) $request->user()?->can('cms_documentos_legales_publicar'),
            'tiny_api_key' => $this->tinyApiKey(),
            'defaultSections' => CmsLegalDocument::defaultSections($type),
        ], $this->opcionesDeDiseno()));
    }

    public function store(Request $request)
    {
        $validated = $this->validar($request);
        $puedePublicar = (bool) $request->user()?->can('cms_documentos_legales_publicar');
        $activar = $puedePublicar && $request->boolean('is_active');

        $document = DB::transaction(function () use ($validated, $activar) {
            if ($activar) {
                CmsLegalDocument::where('type', $validated['type'])->update([
                    'is_active' => false,
                    'updated_by' => Auth::id(),
                ]);
            }

            return CmsLegalDocument::create([
                'type' => $validated['type'],
                'version' => CmsLegalDocument::nextVersion($validated['type']),
                'title' => $validated['title'],
                'content' => $validated['content'],
                'sections' => $validated['sections'],
                'design' => $validated['design'],
                'effective_from' => $validated['effective_from'],
                'is_active' => $activar,
                'published_at' => $activar ? now() : null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        });

        return redirect()
            ->route('cms_legal_documents_list', ['type' => $document->type])
            ->with('message', 'Versión v' . $document->version . ' guardada correctamente.');
    }

    public function edit($id)
    {
        $document = CmsLegalDocument::findOrFail($id);

        return Inertia::render('CMS::LegalDocuments/Edit', array_merge([
            'document' => $document,
            'types' => CmsLegalDocument::TYPES,
            'canPublish' => (bool) request()->user()?->can('cms_documentos_legales_publicar'),
            'tiny_api_key' => $this->tinyApiKey(),
        ], $this->opcionesDeDiseno()));
    }

    public function update(Request $request, $id)
    {
        $document = CmsLegalDocument::findOrFail($id);
        $validated = $this->validar($request, $document);

        $puedePublicar = (bool) $request->user()?->can('cms_documentos_legales_publicar');
        $activar = $puedePublicar && $request->boolean('is_active');

        DB::transaction(function () use ($document, $validated, $activar, $puedePublicar) {
            $document->title = $validated['title'];
            $document->content = $validated['content'];
            $document->sections = $validated['sections'];
            $document->design = $validated['design'];
            $document->effective_from = $validated['effective_from'];
            $document->updated_by = Auth::id();

            // Sin permiso de publicación no se toca el estado: un editor no
            // debe poder despublicar el documento por accidente al guardar.
            if ($puedePublicar) {
                if ($activar && ! $document->is_active) {
                    CmsLegalDocument::where('type', $document->type)
                        ->whereKeyNot($document->getKey())
                        ->update([
                            'is_active' => false,
                            'updated_by' => Auth::id(),
                        ]);

                    $document->is_active = true;
                    $document->published_at = now();
                } elseif (! $activar) {
                    $document->is_active = false;
                }
            }

            $document->save();
        });

        return redirect()
            ->route('cms_legal_documents_list', ['type' => $document->type])
            ->with('message', 'Versión v' . $document->version . ' actualizada correctamente.');
    }

    /**
     * Publica una versión y desactiva la que estaba vigente en su tipo.
     */
    public function activate(Request $request, $id)
    {
        $document = CmsLegalDocument::findOrFail($id);

        if (! $request->user()?->can('cms_documentos_legales_publicar')) {
            abort(403);
        }

        if ($document->is_active) {
            return response()->json([
                'success' => true,
                'message' => 'La versión v' . $document->version . ' ya está publicada.',
            ]);
        }

        $document->activate();

        return response()->json([
            'success' => true,
            'message' => 'La versión v' . $document->version . ' quedó vigente y es la que verá la web.',
        ]);
    }

    /**
     * Clona una versión como borrador nuevo con la fecha de hoy. La fecha de
     * vigencia y el contenido se pueden ajustar después desde el formulario.
     */
    public function duplicate(Request $request, $id)
    {
        $original = CmsLegalDocument::findOrFail($id);

        $clone = DB::transaction(function () use ($original) {
            return CmsLegalDocument::create([
                'type' => $original->type,
                'version' => CmsLegalDocument::nextVersion($original->type),
                'title' => $original->title,
                'content' => $original->content,
                'sections' => $original->sections,
                'design' => $original->design,
                'effective_from' => now()->toDateString(),
                'is_active' => false,
                'published_at' => null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Se creó la versión v' . $clone->version . ' como copia de la v' . $original->version . '. Revísala y publícala cuando esté lista.',
            'id' => $clone->id,
        ]);
    }

    /**
     * Elimina un borrador. Una versión que ya estuvo publicada no se puede
     * borrar: pudo quedar referenciada por aceptaciones de usuarios y la web
     * puede estar mostrándola. En ese caso se deja como histórica.
     */
    public function destroy($id)
    {
        $document = CmsLegalDocument::findOrFail($id);

        if ($document->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar la versión vigente. Publica otra versión del mismo tipo primero.',
            ]);
        }

        if ($document->published_at) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar una versión que ya fue publicada, porque puede estar asociada a aceptaciones de usuarios. Solo se eliminan borradores.',
            ]);
        }

        $document->delete();

        return response()->json([
            'success' => true,
            'message' => 'Versión v' . $document->version . ' eliminada correctamente.',
        ]);
    }

    /**
     * Reglas compartidas por el alta y la edición. El tipo solo se elige al
     * crear: una versión no puede cambiar de documento.
     */
    private function validar(Request $request, ?CmsLegalDocument $document = null): array
    {
        $reglas = [
            'title' => 'required|string|max:255',
            'effective_from' => 'required|date',
            'is_active' => 'nullable|boolean',
            'sections' => 'required|array|min:1|max:40',
            'sections.*.kind' => ['required', Rule::in(array_keys(CmsLegalDocument::SECTION_KINDS))],
            'sections.*.eyebrow' => 'nullable|string|max:120',
            'sections.*.date_text' => 'nullable|string|max:120',
            'sections.*.title' => 'nullable|string|max:180',
            'sections.*.body' => 'nullable|string',
            'sections.*.tone' => ['nullable', Rule::in(['info', 'warning', 'success'])],
            'sections.*.visible' => 'nullable|boolean',
            'sections.*.button_text' => 'nullable|string|max:60',
            'sections.*.button_link' => 'nullable|string|max:500',
            'sections.*.items' => 'nullable|array|max:40',
            'sections.*.items.*.title' => 'nullable|string|max:180',
            'sections.*.items.*.body' => 'nullable|string',
            'sections.*.items.*.value' => 'nullable|string|max:180',
            'sections.*.items.*.label' => 'nullable|string|max:120',
            'sections.*.items.*.link' => 'nullable|string|max:500',
            'design' => 'nullable|array',
            'design.accent' => ['nullable', Rule::in(array_keys(CmsLegalDocument::ACCENTS))],
            'design.show_index' => 'nullable|boolean',
            'design.hero_image' => 'nullable|string|max:500',
        ];

        if ($document === null) {
            $reglas['type'] = ['required', Rule::in(array_keys(CmsLegalDocument::TYPES))];
        }

        $validated = $request->validate($reglas, [
            'type.required' => 'Selecciona el tipo de documento.',
            'type.in' => 'El tipo de documento no es válido.',
            'title.required' => 'El título del documento es obligatorio.',
            'title.max' => 'El título no puede superar los 255 caracteres.',
            'effective_from.required' => 'Indica desde qué fecha es vigente esta versión.',
            'effective_from.date' => 'La fecha de vigencia no es válida.',
            'sections.required' => 'La página necesita al menos una sección.',
            'sections.min' => 'La página necesita al menos una sección.',
            'sections.max' => 'La página no puede tener más de 40 secciones.',
            'sections.*.kind.required' => 'Cada sección debe tener un tipo de bloque.',
            'sections.*.kind.in' => 'Hay una sección con un tipo de bloque no válido.',
            'sections.*.date_text.max' => 'La línea de fecha no puede superar los 120 caracteres.',
            'design.accent.in' => 'El color de acento seleccionado no es válido.',
        ]);

        $validated['sections'] = CmsLegalDocument::normalizeSections($validated['sections']);

        if ($validated['sections'] === []) {
            throw ValidationException::withMessages([
                'sections' => 'Agrega al menos una sección a la página.',
            ]);
        }

        // TinyMCE envía etiquetas vacías cuando no se escribió nada; se valida
        // sobre el texto visible para no publicar una página en blanco.
        $validated['content'] = CmsLegalDocument::htmlFromSections($validated['sections']);
        $textoVisible = trim(strip_tags(str_replace('&nbsp;', ' ', $validated['content'])));

        if ($textoVisible === '') {
            throw ValidationException::withMessages([
                'sections' => 'La página no tiene contenido visible. Escribe al menos una sección.',
            ]);
        }

        $validated['design'] = array_merge(
            CmsLegalDocument::DEFAULT_DESIGN,
            is_array($validated['design'] ?? null) ? $validated['design'] : []
        );

        return $validated;
    }

    /**
     * Catálogo de bloques y colores que el formulario usa para armar la
     * página. Se envía desde el servidor para que el editor no dependa de
     * etiquetas duplicadas en el frontend.
     */
    private function opcionesDeDiseno(): array
    {
        return [
            'sectionKinds' => collect(CmsLegalDocument::SECTION_KINDS)
                ->map(fn (array $config) => [
                    'label' => $config['label'],
                    'description' => $config['description'],
                ])
                ->all(),
            'accents' => CmsLegalDocument::ACCENTS,
            'defaultDesign' => CmsLegalDocument::DEFAULT_DESIGN,
        ];
    }

    private function tipoSolicitado($tipo): string
    {
        return is_string($tipo) && array_key_exists($tipo, CmsLegalDocument::TYPES)
            ? $tipo
            : CmsLegalDocument::TYPE_TERMS;
    }

    private function tinyApiKey(): ?string
    {
        return Parameter::where('parameter_code', 'P000010')->value('value_default');
    }
}
