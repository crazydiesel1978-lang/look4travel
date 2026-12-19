<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CruiseOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{id: int, title: string, routeTitle?: string|null, ship?: string|null, start?: string|null}  $cruise
     */
    public function __construct(
        public array $cruise,
        public string $customerName,
        public string $customerPhone,
        public string $customerEmail,
        public int $guests,
        public string $comment,
        public string $cruiseUrl,
        public string $infoflotUrl,
    ) {}

    public function envelope(): Envelope
    {
        $title = $this->cruise['routeTitle'] ?: ($this->cruise['title'] ?? 'Круиз');

        return new Envelope(
            subject: 'Заявка на круиз: '.$title,
            replyTo: [$this->customerEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.cruise-order',
        );
    }
}
