<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class StockMovement extends Model
{
    /** Jenis perubahan: kode => label */
    public const TYPES = [
        'in'      => 'Masuk',
        'out'     => 'Keluar',
        'initial' => 'Stok awal',
    ];

    protected $fillable = [
        'product_id', 'user_id', 'type', 'quantity', 'stock_before', 'stock_after', 'note',
    ];

    public function product(): BelongsTo
    {
        // produk nonaktif tetap harus tampil di riwayat
        return $this->belongsTo(Product::class)->withoutGlobalScopes();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getLocalTimeAttribute(): Carbon
    {
        return $this->created_at->copy()->timezone(Sale::TIMEZONE);
    }
}
