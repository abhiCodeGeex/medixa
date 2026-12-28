<?php

namespace App\Models\Mavira;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $table = 'mavira_order_items';

    protected $fillable = ['order_id', 'patient_id', 'product', 'quantity', 'unit_cents', 'line_cents'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function productName(): string
    {
        return (string) config('mavira.products.'.$this->product.'.name', $this->product);
    }
}
