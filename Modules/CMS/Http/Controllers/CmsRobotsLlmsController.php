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
 * Lee y guarda robots.txt y llms.txt. No usa la base de datos: el archivo es
 * la unica fuente. La copia principal vive en storage/app, que siempre tiene
 * permiso de escritura, y se sirve desde las rutas /robots.txt y /llms.txt.
 * Tambien se intenta escribir una copia en public/ por si el servidor sirve
 * archivos estaticos; si no se puede, no afecta.
 */
class CmsRobotsLlmsController extends Controller
{
    /** Clave de la pestana => nombre del archivo. */
    private const FILES = [
        'llms' => 'llms.txt',
        'robots' => 'robots.txt',
    ];

    public function index(): Response
    {
        $files = [];

        foreach (self::FILES as $key => $name) {
            $path = $this->sourcePath($name);
            $exists = $path !== null;

            $files[$key] = [
                'name' => $name,
                'content' => $exists ? (string) File::get($path) : '',
                'exists' => $exists,
                'size' => $exists ? File::size($path) : 0,
                'updated_at' => $exists ? date('d/m/Y H:i', File::lastModified($path)) : null,
                'editable' => true,
            ];
        }

        return Inertia::render('CMS::RobotsLlms/Index', [
            'files' => $files,
            // Dominio real desde el que se abre el panel, no APP_URL.
            'appUrl' => rtrim(request()->getSchemeAndHttpHost() ?: config('app.url'), '/'),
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

        try {
            File::ensureDirectoryExists(dirname($this->storagePath($name)));
            File::put($this->storagePath($name), $content);

            // Copia opcional en public/: si el servidor no deja escribir, se ignora.
            $this->writeToPublic($name, $content);

            return back()->with('success', "Archivo {$name} guardado.");
        } catch (\Throwable $e) {
            return back()->withErrors([
                'content' => "No se pudo guardar {$name}: " . $e->getMessage(),
            ]);
        }
    }

    /** Sirve robots.txt o llms.txt al publico. */
    public function show(string $file)
    {
        abort_unless(array_key_exists($file, self::FILES), 404);

        $name = self::FILES[$file];
        $path = $this->sourcePath($name);

        if ($path === null) {
            abort(404);
        }

        return response(File::get($path), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    private function storagePath(string $name): string
    {
        return storage_path('app/' . $name);
    }

    /**
     * Archivo que se muestra y se sirve: el de storage (el que se edita) y, si
     * todavia no se guardo nunca, el de public/.
     */
    private function sourcePath(string $name): ?string
    {
        $storage = $this->storagePath($name);

        if (File::exists($storage)) {
            return $storage;
        }

        $public = public_path($name);

        return File::exists($public) ? $public : null;
    }

    private function writeToPublic(string $name, string $content): void
    {
        $path = public_path($name);

        try {
            if (File::exists($path) && ! is_writable($path)) {
                @chmod($path, 0664);
            }

            File::put($path, $content);
        } catch (\Throwable $e) {
            // Sin permisos en public/: la ruta de la aplicacion sirve el archivo.
        }
    }
}
