<?php

namespace App\Mail;

use App\Models\Tour;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TourOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tour $tour,
        public string $customerName,
        public string $customerPhone,
        public string $customerEmail,
        public int $guests,
        public string $comment,
        public string $tourUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Заявка на тур: '.$this->tour->title,
            replyTo: [$this->customerEmail],
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.tour-order',
        );
    }
}
