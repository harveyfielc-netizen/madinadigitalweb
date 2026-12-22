<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $headline,
        public string $intro
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[MDN Printing] {$this->headline} ({$this->order->order_number})"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-notification'
        );
    }
}
