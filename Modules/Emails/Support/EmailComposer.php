<?php

namespace Modules\Emails\Support;

use App\Support\MailSender;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Emails\Mail\ComposedMail;
use Throwable;

/**
 * Envía correos redactados desde el módulo (con plantilla o HTML libre) y
 * adjuntos subidos por el usuario.
 */
class EmailComposer
{
    /**
     * Guarda los adjuntos en storage/app/emails/adjuntos y encola el correo.
     *
     * @param  array<int, UploadedFile>  $uploads
     * @param  array<int, array{path: string, name: string}>  $extraFiles  archivos ya guardados (comprobantes)
     * @param  bool  $asPaymentDocument  usar la cuenta de comprobantes de pago
     * @return array{ok: bool, message: string}
     */
    public function send(string $to, string $subject, string $html, array $uploads = [], array $extraFiles = [], bool $asPaymentDocument = false): array
    {
        $to = trim($to);

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'El correo del destinatario no es válido.'];
        }

        if (trim($subject) === '') {
            return ['ok' => false, 'message' => 'El asunto no puede quedar vacío.'];
        }

        if (trim($html) === '') {
            return ['ok' => false, 'message' => 'El contenido del correo no puede quedar vacío.'];
        }

        $files = $extraFiles;

        try {
            foreach ($uploads as $upload) {
                if (! $upload instanceof UploadedFile || ! $upload->isValid()) {
                    continue;
                }

                $original = $upload->getClientOriginalName() ?: 'adjunto';
                $safe = Str::slug(pathinfo($original, PATHINFO_FILENAME)) ?: 'adjunto';
                $extension = pathinfo($original, PATHINFO_EXTENSION);
                $name = $safe . ($extension ? '.' . $extension : '');

                $saved = Storage::disk('local')->putFileAs(
                    'emails/adjuntos/' . now()->format('Y/m'),
                    $upload,
                    Str::random(12) . '-' . $name,
                );

                if (! $saved) {
                    continue;
                }

                $files[] = [
                    'path' => Storage::disk('local')->path($saved),
                    'name' => $name,
                ];
            }

            $mailable = new ComposedMail($subject, $html, $files, $asPaymentDocument);
            $mailer = $asPaymentDocument ? MailSender::comprobantesMailer() : null;

            if ($mailer) {
                Mail::mailer($mailer)->to($to)->queue($mailable);
            } else {
                Mail::to($to)->queue($mailable);
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return ['ok' => false, 'message' => 'No se pudo enviar el correo: ' . $exception->getMessage()];
        }

        return ['ok' => true, 'message' => 'Correo enviado a ' . $to . '.'];
    }
}
