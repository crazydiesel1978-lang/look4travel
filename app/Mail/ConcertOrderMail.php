<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConcertOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $eventTitle,
        public string $customerName,
        public string $customerPhone,
        public string $customerEmail,
        public int $guests,
        public string $ticket,
        public string $comment,
        public string $pageUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Заявка на билеты: '.$this->eventTitle,
            replyTo: [$this->customerEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.concert-order',
        );
    }
}
