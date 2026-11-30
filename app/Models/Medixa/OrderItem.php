<?php

namespace App\Models\Medixa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $table = 'medixa_order_items';

    protected $fillable = ['order_id', 'participant_id', 'product', 'quantity', 'unit_cents', 'line_cents'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant_id');
    }

    public function productName(): string
    {
        return (string) config('medixa.products.'.$this->product.'.name', $this->product);
    }
}
