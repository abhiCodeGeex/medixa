<?php

namespace App\Mail\Medixa;

use App\Models\Medixa\Order;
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
            subject: config('medixa.brand.name', 'Medixa').' order '.$this->order->reference.' received',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'medixa.mail.order-confirmation', with: [
            'order' => $this->order->loadMissing('items.participant'),
            'url' => route('medixa.orders.show', $this->order),
        ]);
    }
}
