<?php

namespace Modules\Security\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Security\Entities\SecurityBaseText;

/**
 * Pantalla "Textos base" del módulo Security (Configuraciones).
 *
 * Muestra los bloques A a F para que el negocio edite su texto sin tocar
 * código. Cada bloque se guarda por separado; un texto vacío deja el bloque
 * oculto en las pantallas que lo usan.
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
            ])
            ->values();

        return Inertia::render('Security::BaseTexts/Index', [
            'blocks' => $blocks,
        ]);
    }

    /**
     * Guarda el texto de un bloque. Se limpia el HTML pegado por error: los
     * textos se muestran como texto plano en las pantallas comerciales.
     */
    public function update(Request $request, string $code)
    {
        $block = SecurityBaseText::where('code', strtoupper($code))->firstOrFail();

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:10000'],
        ]);

        $body = trim(strip_tags((string) ($data['body'] ?? '')));

        $block->update([
            'body' => $body !== '' ? $body : null,
        ]);

        return redirect()->back()->with(
            'message',
            "Se guardó el bloque {$block->code}."
        );
    }
}
