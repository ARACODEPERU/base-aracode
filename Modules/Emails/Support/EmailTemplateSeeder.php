<?php

namespace Modules\Emails\Support;

use Modules\Emails\Entities\EmailTemplate;

/**
 * Crea las plantillas que falten con el HTML de diseño actual.
 *
 * Es idempotente: no pisa una plantilla que ya existe y tiene contenido. La
 * pantalla llama a ensure() para que el módulo quede listo solo con migrar.
 */
class EmailTemplateSeeder
{
    public static function ensure(): void
    {
        if (! EmailTemplate::tableExists()) {
            return;
        }

        foreach (EmailTemplateCatalog::all() as $key => $definition) {
            $template = EmailTemplate::query()->firstOrCreate(
                ['key' => $key],
                [
                    'module' => $definition['module'] ?? 'Core',
                    'module_label' => $definition['module_label'] ?? 'Sistema',
                    'name' => $definition['name'],
                    'group' => $definition['group'] ?? 'General',
                    'description' => $definition['description'] ?? null,
                    'view' => $definition['view'] ?? null,
                    'subject' => $definition['subject'],
                    'body' => EmailTemplateCatalog::seedHtml($key),
                    'variables' => $definition['tokens'] ?? [],
                    'loops' => $definition['loops'] ?? [],
                    'attachments' => $definition['attachments'] ?? [],
                    'active' => true,
                    'seeded_at' => now(),
                ],
            );

            if (trim((string) $template->body) === '') {
                $template->update([
                    'body' => EmailTemplateCatalog::seedHtml($key),
                    'variables' => $definition['tokens'] ?? [],
                    'loops' => $definition['loops'] ?? [],
                    'attachments' => $definition['attachments'] ?? [],
                    'seeded_at' => now(),
                ]);
            }
        }
    }
}
