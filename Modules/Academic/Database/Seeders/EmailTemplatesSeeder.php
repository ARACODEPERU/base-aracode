<?php

namespace Modules\Academic\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Academic\Entities\AcaEmailTemplate;
use Modules\Academic\Support\EmailTemplateCatalog;

/**
 * Crea las plantillas que falten con el HTML del diseño actual.
 *
 * Se puede ejecutar varias veces: no pisa una plantilla que ya existe y tiene
 * contenido. La pantalla también llama a `ensure()` para que producción quede
 * lista solo con `php artisan migrate`.
 */
class EmailTemplatesSeeder extends Seeder
{
    public function run(): void
    {
        self::ensure();
    }

    /** Crea las filas faltantes y rellena las que quedaron sin HTML. */
    public static function ensure(): void
    {
        foreach (EmailTemplateCatalog::all() as $key => $definition) {
            $template = AcaEmailTemplate::query()->firstOrCreate(
                ['key' => $key],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'view' => $definition['view'],
                    'subject' => $definition['subject'],
                    'body' => EmailTemplateCatalog::seedHtml($key),
                    'variables' => EmailTemplateCatalog::tokens($key),
                    'active' => true,
                    'seeded_at' => now(),
                ],
            );

            if ($template->wasRecentlyCreated) {
                continue;
            }

            self::repairBody($template);

            if (trim((string) $template->body) === '') {
                $template->update([
                    'body' => EmailTemplateCatalog::seedHtml($key),
                    'variables' => EmailTemplateCatalog::tokens($key),
                    'seeded_at' => now(),
                ]);
            }
        }
    }

    /**
     * Corrige dos defectos de la primera version de las semillas.
     *
     * Solo reemplaza textos exactos de esas semillas, así que no toca una
     * plantilla que el admin ya editó en esas partes. Es idempotente.
     */
    private static function repairBody(AcaEmailTemplate $template): void
    {
        $body = (string) $template->body;
        $fixed = str_replace(
            'src="{{enlaces.plataforma}}/img/banner-email.jpg"',
            'src="https://academy.globalcpaperu.com/img/banner-email.jpg"',
            $body,
        );

        $fixed = str_replace([
            "        <p>\n            <b>Tu acceso ya está habilitado.</b> <br>",
            "            academy.globalcpaperu.com<br>\n        </p>\n        <p style=\"text-align: center; font-size: 14px;\">",
        ], [
            "        <div>\n            <b>Tu acceso ya está habilitado.</b> <br>",
            "            academy.globalcpaperu.com<br>\n        </div>\n        <p style=\"text-align: center; font-size: 14px;\">",
        ], $fixed);

        if ($fixed !== $body) {
            $template->update(['body' => $fixed]);
        }
    }
}
