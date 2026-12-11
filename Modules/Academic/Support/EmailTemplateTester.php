<?php

namespace Modules\Academic\Support;

use App\Mail\EmailTemplateTestMail;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envía un correo de prueba con los adjuntos de relleno.
 *
 * No toca ninguna marca del sistema (email_sent, pasos de la negociación,
 * historial de envíos): solo manda el HTML al correo elegido.
 */
class EmailTemplateTester
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function send(string $key, string $to, string $subject, string $html): array
    {
        try {
            Mail::to($to)->send(new EmailTemplateTestMail(
                $subject,
                $html,
                EmailTemplateAttachments::placeholders(EmailTemplateCatalog::attachmentKinds($key)),
            ));
        } catch (Throwable $exception) {
            return ['ok' => false, 'message' => 'No se pudo enviar el correo de prueba: ' . $exception->getMessage()];
        }

        return ['ok' => true, 'message' => 'Correo de prueba enviado a ' . $to . '.'];
    }
}
