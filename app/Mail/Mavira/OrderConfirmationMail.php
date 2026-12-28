<?php

namespace App\Mail\Mavira;

use App\Models\Mavira\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent (not queued) when an ID card / wristband order is placed. */
class OrderConfirmationMail extends Mailable
{
    use SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: config('mavira.brand.name', 'Mavira Health').' order '.$this->order->reference.' received',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mavira.mail.order-confirmation', with: [
            'order' => $this->order->loadMissing('items.patient'),
            'url' => route('mavira.orders.show', $this->order),
        ]);
    }
}
