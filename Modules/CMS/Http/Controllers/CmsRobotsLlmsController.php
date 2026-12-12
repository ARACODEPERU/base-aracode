<?php

namespace Modules\CMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pantalla CMS > LLMs / Robots.
 *
 * Lee y guarda directamente public/robots.txt y public/llms.txt. No usa la
 * base de datos: el archivo es la unica fuente y se crea si no existe.
 */
class CmsRobotsLlmsController extends Controller
{
    /** Clave de la pestana => nombre del archivo en public/. */
    private const FILES = [
        'llms' => 'llms.txt',
        'robots' => 'robots.txt',
    ];

    public function index(): Response
    {
        $files = [];

        foreach (self::FILES as $key => $name) {
            $path = public_path($name);
            $exists = File::exists($path);

            $files[$key] = [
                'name' => $name,
                'content' => $exists ? (string) File::get($path) : '',
                'exists' => $exists,
                'size' => $exists ? File::size($path) : 0,
                'updated_at' => $exists ? date('d/m/Y H:i', File::lastModified($path)) : null,
                'editable' => $exists ? is_writable($path) : is_writable(public_path()),
            ];
        }

        return Inertia::render('CMS::RobotsLlms/Index', [
            'files' => $files,
            'appUrl' => config('app.url'),
        ]);
    }

    public function update(Request $request, string $file): RedirectResponse
    {
        abort_unless(array_key_exists($file, self::FILES), 404);

        $data = $request->validate([
            'content' => ['present', 'string', 'max:1000000'],
        ]);

        // Guardar siempre con saltos de linea LF, igual en todos los servidores.
        $content = str_replace(["\r\n", "\r"], "\n", $data['content']);

        $name = self::FILES[$file];
        $path = public_path($name);

        try {
            if (File::exists($path) && ! is_writable($path)) {
                @chmod($path, 0664);
            }

            File::put($path, $content);

            return back()->with('success', "Archivo {$name} guardado.");
        } catch (\Throwable $e) {
            return back()->withErrors([
                'content' => "No se pudo guardar {$name}: " . $e->getMessage(),
            ]);
        }
    }
}
