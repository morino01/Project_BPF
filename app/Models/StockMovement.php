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

    /** Alasan mengurangi stok: kode => label (wajib dipilih saat "Kurangi"). */
    public const REASONS = [
        'damaged' => 'Rusak',
        'expired' => 'Kedaluwarsa',
        'lost'    => 'Hilang',
        'mistake' => 'Salah input',
    ];

    protected $fillable = [
        'product_id', 'user_id', 'type', 'reason', 'quantity', 'stock_before', 'stock_after', 'note',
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

    public function getReasonLabelAttribute(): ?string
    {
        return $this->reason ? (self::REASONS[$this->reason] ?? $this->reason) : null;
    }

    public function getLocalTimeAttribute(): Carbon
    {
        return $this->created_at->copy()->timezone(Sale::TIMEZONE);
    }
}
