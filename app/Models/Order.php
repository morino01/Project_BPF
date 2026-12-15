<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Order extends Model
{
    public const STATUSES = [
        'pending'   => 'Menunggu',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'order_number', 'token', 'customer_name', 'customer_phone', 'note', 'total',
        'status', 'sale_id', 'handled_by', 'handled_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getLocalTimeAttribute(): Carbon
    {
        return $this->created_at->copy()->timezone(Sale::TIMEZONE);
    }

    public function getFormattedTotalAttribute(): string
    {
        return Product::rupiah($this->total);
    }

    /** Ringkasan barang satu baris, mis. "2 pcs Pulpen, 1 pack Kertas A4". */
    public function getItemsSummaryAttribute(): string
    {
        return $this->items
            ->map(fn (OrderItem $item) => $item->quantity.' '.$item->unit.' '.$item->product_name)
            ->join(', ');
    }
}
