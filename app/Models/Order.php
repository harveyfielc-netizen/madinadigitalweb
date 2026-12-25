<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'order_number', 'customer_name', 'customer_email', 'customer_phone',
        'shipping_address', 'shipping_courier', 'shipping_service', 'shipping_weight_grams', 'tracking_number',
        'notes', 'subtotal', 'shipping_cost', 'whatsapp_notifications_opt_in',
        'grand_total', 'status', 'payment_method', 'payment_status', 'payment_transaction_id', 'payment_type', 'snap_token', 'snap_redirect_url', 'paid_at', 'payment_payload', 'payment_proof_path', 'payment_reference', 'payment_submitted_at', 'payment_verified_by',
    ];

    protected $casts = ['subtotal' => 'integer', 'shipping_cost' => 'integer', 'shipping_weight_grams' => 'integer', 'grand_total' => 'integer', 'paid_at' => 'datetime', 'payment_payload' => 'array', 'payment_submitted_at' => 'datetime', 'whatsapp_notifications_opt_in' => 'boolean'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function files(): HasMany { return $this->hasMany(OrderFile::class); }
    public function statusHistories(): HasMany { return $this->hasMany(OrderStatusHistory::class)->oldest()->orderBy('id'); }

    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            $order->statusHistories()->create(['status' => $order->status]);
        });

        static::updated(function (Order $order): void {
            if ($order->wasChanged('status')) {
                $order->statusHistories()->create(['status' => $order->status]);
            }
        });
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp' . number_format($this->grand_total, 0, ',', '.');
    }
}
