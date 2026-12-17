<?php

namespace Modules\Academic\Support;

/**
 * Compatibilidad: las plantillas editables ahora viven en el módulo Emails.
 * Este trait delega en Modules\Emails\Support\UsesEmailTemplate para que los
 * Mailables existentes sigan funcionando sin cambiar sus imports.
 */
trait UsesEmailTemplate
{
    use \Modules\Emails\Support\UsesEmailTemplate;
}
