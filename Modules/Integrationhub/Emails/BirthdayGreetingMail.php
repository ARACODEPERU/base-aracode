<?php

namespace Modules\Integrationhub\Emails;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Emails\Support\UsesEmailTemplate;

class BirthdayGreetingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    use UsesEmailTemplate;

    public string $personName;

    /**
     * Create a new message instance.
     */
    public function __construct(string $personName)
    {
        $this->personName = $personName;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailTemplateResult()['subject'] ?? '🎉 ¡Feliz Cumpleaños!',
        );
    }

    protected function emailTemplateKey(): string
    {
        return 'cumpleanos';
    }

    /** @return array<string, mixed> */
    protected function emailTemplateData(): array
    {
        return [
            'persona' => ['nombre' => $this->personName],
            'empresa' => ['nombre' => (string) config('app.name')],
        ];
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $template = $this->emailTemplateResult();

        if ($template) {
            return new Content(htmlString: $template['html']);
        }

        return new Content(
            view: 'integrationhub::emails.birthday-greeting',
            with: [
                'personName' => $this->personName,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
