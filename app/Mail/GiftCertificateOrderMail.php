<?php

namespace App\Mail;

use App\Models\GiftCertificateOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GiftCertificateOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public GiftCertificateOrder $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Сертификат '.$this->order->code.' — '.$this->order->modeLabel(),
            replyTo: [$this->order->buyer_email],
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.gift-certificate-order',
        );
    }
}
