<?php

namespace Modules\Emails\Support;

use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Log;
use Modules\Emails\Entities\EmailLog;
use Modules\Emails\Entities\EmailProtection;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as SymfonyEmail;
use Throwable;

/**
 * Escucha cada correo que Laravel envía (incluidos los que salen de la cola)
 * y lo guarda en `emails_logs`.
 *
 * Nunca interrumpe el envío: cualquier error al registrar se escribe en log.
 */
class EmailLogRecorder
{
    public function handle(MessageSent $event): void
    {
        try {
            if (! EmailLog::tableExists()) {
                return;
            }

            $original = $event->sent->getOriginalMessage();

            if (! $original instanceof SymfonyEmail) {
                return;
            }

            $html = $this->bodyString($original->getHtmlBody());
            $text = $this->bodyString($original->getTextBody());

            $messageId = '';

            try {
                $header = $original->getHeaders()->get('Message-ID');
                $messageId = $header ? trim((string) $header->getBodyAsString()) : '';
            } catch (Throwable $exception) {
                $messageId = '';
            }

            $attachments = [];

            foreach ($original->getAttachments() as $part) {
                $size = 0;

                try {
                    $body = $part->getBody();
                    $size = is_string($body) ? strlen($body) : 0;
                } catch (Throwable $exception) {
                    $size = 0;
                }

                $attachments[] = [
                    'name' => $part->getFilename(),
                    'mime' => $part->getContentType(),
                    'size' => $size,
                ];
            }

            $mailer = (string) config('mail.default', 'smtp');
            $host = (string) (config('mail.mailers.smtp.host') ?: '');
            $provider = $host !== '' ? $host : $mailer;

            $from = $original->getFrom()[0] ?? null;

            $log = new EmailLog([
                'message_id' => $messageId !== '' ? mb_substr($messageId, 0, 190) : null,
                'mailer' => mb_substr($mailer, 0, 60),
                'provider' => mb_substr($provider, 0, 190),
                'from_address' => $from instanceof Address ? $from->getAddress() : null,
                'from_name' => $from instanceof Address ? $from->getName() : null,
                'to_emails' => $this->addresses($original->getTo()),
                'cc_emails' => $this->addresses($original->getCc()),
                'bcc_emails' => $this->addresses($original->getBcc()),
                'subject' => mb_substr((string) $original->getSubject(), 0, 500),
                'body_html' => $html !== '' ? mb_substr($html, 0, 500000) : null,
                'body_text' => $text !== '' ? mb_substr($text, 0, 500000) : null,
                'attachments' => $attachments,
                'status' => 'enviado',
                'sent_at' => now(),
            ]);

            $reason = EmailProtection::matchesLog($log);

            if ($reason) {
                $log->is_protected = true;
                $log->protection_reason = $reason;
            }

            $log->save();
        } catch (Throwable $exception) {
            Log::warning('No se pudo registrar el correo enviado en el módulo Emails: ' . $exception->getMessage());
        }
    }

    /**
     * @param  array<int, Address>  $list
     * @return array<int, array{address: string, name: string}>
     */
    private function addresses(array $list): array
    {
        return array_map(
            static fn (Address $address) => [
                'address' => $address->getAddress(),
                'name' => $address->getName(),
            ],
            $list,
        );
    }

    private function bodyString(mixed $body): string
    {
        if (is_resource($body)) {
            $contents = stream_get_contents($body);

            return is_string($contents) ? $contents : '';
        }

        return is_string($body) ? $body : '';
    }
}
