<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'unit', 'pcs_per_unit', 'price', 'quantity', 'subtotal',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->unit === 'pack' ? 'Pack (isi '.$this->pcs_per_unit.' pcs)' : 'Pcs';
    }
}
