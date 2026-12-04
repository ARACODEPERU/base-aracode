<?php

namespace Modules\Security\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Entities\CmsLegalDocument;
use Modules\Security\Entities\SecurityBaseText;
use Modules\Security\Entities\SecurityBaseTextOption;

/**
 * Pantalla "Textos base" del módulo Security (Configuraciones).
 *
 * Muestra los bloques A a F para que el negocio edite su texto sin tocar
 * código. Los bloques A a E se guardan como texto; el bloque F son las tres
 * casillas legales, que se editan por separado con su texto, su enlace y su
 * visibilidad en la web. Cada bloque se guarda por separado; un texto vacío deja
 * el bloque oculto en las pantallas que lo usan.
 *
 * Ver y editar exigen el permiso conf_textos.
 */
class BaseTextController extends Controller
{
    public function index(): Response
    {
        $defaults = SecurityBaseText::defaults();

        $blocks = SecurityBaseText::ordered()
            ->map(fn (SecurityBaseText $block) => [
                'code' => $block->code,
                'name' => $block->name,
                'place' => $block->place,
                'body' => (string) $block->body,
                'default' => $defaults[$block->code] ?? null,
                // Visibilidad maestra: si se apaga, el bloque no se ve en ningún
                // curso. El permiso decide si el curso puede configurarlo.
                'visible' => (bool) $block->getAttribute('visible'),
                'allow_course_config' => (bool) $block->getAttribute('allow_course_config'),
            ])
            ->values();

        // Casillas legales del bloque F: cada una con su texto, su enlace y si se
        // muestra en la ficha de negociación.
        $options = SecurityBaseTextOption::ordered()
            ->map(fn (SecurityBaseTextOption $option) => [
                'key' => $option->key,
                'label' => (string) $option->label,
                'url' => (string) $option->url,
                'legal_type' => (string) $option->legal_type,
                'visible' => (bool) $option->visible,
            ])
            ->values();

        // Tipos del mantenedor de documentos legales del CMS: cada casilla elige de
        // cuál toma la versión que queda en la constancia del cliente.
        $legalTypes = collect(CmsLegalDocument::TYPES)
            ->map(fn (string $label, string $type) => [
                'value' => $type,
                'label' => $label,
            ])
            ->values();

        // Versión vigente de cada tipo, para mostrar qué se guardará al aceptar.
        $activeVersions = CmsLegalDocument::query()
            ->where('is_active', true)
            ->get(['id', 'type', 'version', 'title'])
            ->keyBy('type')
            ->map(fn (CmsLegalDocument $document) => [
                'id' => $document->id,
                'version' => $document->version,
                'title' => $document->title,
            ]);

        return Inertia::render('Security::BaseTexts/Index', [
            'blocks' => $blocks,
            'options' => $options,
            'legal_types' => $legalTypes,
            'active_versions' => $activeVersions,
        ]);
    }

    /**
     * Guarda el texto de un bloque y su visibilidad. Se limpia el HTML pegado
     * por error: los textos se muestran como texto plano en las pantallas
     * comerciales.
     *
     * `visible` manda sobre todo y `allow_course_config` decide si el bloque se
     * puede configurar desde el formulario de curso.
     */
    public function update(Request $request, string $code)
    {
        $block = SecurityBaseText::where('code', strtoupper($code))->firstOrFail();

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:10000'],
            'visible' => ['nullable', 'boolean'],
            'allow_course_config' => ['nullable', 'boolean'],
        ]);

        $body = trim(strip_tags((string) ($data['body'] ?? '')));

        $block->update([
            'body' => $body !== '' ? $body : null,
            'visible' => $request->has('visible')
                ? $request->boolean('visible')
                : $block->getAttribute('visible'),
            'allow_course_config' => $request->has('allow_course_config')
                ? $request->boolean('allow_course_config')
                : $block->getAttribute('allow_course_config'),
        ]);

        return redirect()->back()->with(
            'message',
            "Se guardó el bloque {$block->code}."
        );
    }

    /**
     * Guarda una casilla legal del bloque F: su texto (con el enlace entre
     * corchetes), el enlace del documento y si se muestra en la web.
     */
    public function updateOption(Request $request, string $key)
    {
        $option = SecurityBaseTextOption::where('key', $key)->firstOrFail();

        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/)#i'],
            // Documento legal del CMS del que se toma la versión en la constancia.
            'legal_type' => ['nullable', 'string', Rule::in(array_keys(CmsLegalDocument::TYPES))],
            'visible' => ['required', 'boolean'],
        ], [
            'label.required' => 'El texto de la casilla es obligatorio.',
            'url.regex' => 'Ingresa una URL completa (https://...) o una ruta del sitio que empiece con /.',
        ]);

        $label = trim(strip_tags((string) $data['label']));

        if ($label === '') {
            return redirect()->back()->withErrors([
                'label' => 'El texto de la casilla es obligatorio.',
            ]);
        }

        $option->update([
            'label' => $label,
            'url' => trim((string) ($data['url'] ?? '')) ?: null,
            'legal_type' => trim((string) ($data['legal_type'] ?? '')) ?: null,
            'visible' => (bool) $data['visible'],
        ]);

        return redirect()->back()->with(
            'message',
            "Se guardó la casilla {$option->key}."
        );
    }
}
