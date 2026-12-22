<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['product_id', 'product_name', 'unit_price', 'quantity', 'subtotal', 'specifications', 'material_cost', 'toner_cost'];
    protected $casts = ['unit_price' => 'integer', 'quantity' => 'integer', 'subtotal' => 'integer', 'specifications' => 'array', 'material_cost' => 'integer', 'toner_cost' => 'integer'];
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
