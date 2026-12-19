<?php

namespace App\Mail;

use App\Models\NotificationRule;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class NotificationEventMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{name?: string, title?: ?string, email?: ?string, phone?: ?string, photo_url?: ?string, mag_name?: ?string}|null  $manager
     */
    public function __construct(
        public NotificationRule $rule,
        public string $renderedSubject,
        public string $renderedHtml,
        public ?array $manager = null,
        public ?string $unsubscribeUrl = null,
        public bool $isBroadcast = false,
        public ?string $openPixelUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->renderedSubject,
        );
    }

    public function headers(): Headers
    {
        $text = [];

        if ($this->isBroadcast) {
            $text['Precedence'] = 'bulk';
            $text['X-Auto-Response-Suppress'] = 'OOF, AutoReply';
        }

        if (filled($this->unsubscribeUrl)) {
            $text['List-Unsubscribe'] = '<'.$this->unsubscribeUrl.'>';
            $text['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click';
        }

        return new Headers(
            text: $text,
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.notification-event',
            with: [
                'html' => $this->renderedHtml,
                'subject' => $this->renderedSubject,
                'manager' => $this->manager,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'isBroadcast' => $this->isBroadcast,
                'openPixelUrl' => $this->openPixelUrl,
            ],
        );
    }
}
