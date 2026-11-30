<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** An order for ID products (QR cards, NFC wristbands). */
class Order extends Model
{
    public const STATUSES = [
        'pending_payment' => 'Awaiting payment',
        'awaiting_invoice' => 'Awaiting invoice payment',
        'paid' => 'Paid',
        'in_production' => 'In production',
        'shipped' => 'Shipped',
        'cancelled' => 'Cancelled',
    ];

    protected $table = 'medixa_orders';

    protected $fillable = [
        'reference', 'user_id', 'organisation_id', 'status', 'payment_method',
        'subtotal_cents', 'shipping_cents', 'gst_cents', 'total_cents', 'currency',
        'ship_name', 'ship_address', 'ship_phone', 'stripe_session_id', 'stripe_payment_intent',
        'paid_at', 'shipped_at', 'tracking_number', 'notes',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'shipped_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->reference ??= 'MX-'.Str::upper(Str::random(8));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'organisation_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public static function money(int $cents): string
    {
        return '$'.number_format($cents / 100, 2);
    }
}
