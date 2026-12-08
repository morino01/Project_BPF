<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Sale extends Model
{
    /** Metode pembayaran yang diterima kasir: kode => label */
    public const METHODS = [
        'cash'     => 'Tunai',
        'qris'     => 'QRIS',
        'transfer' => 'Transfer',
    ];

    /** Waktu di struk ditampilkan dalam zona ini (config app masih UTC, jadi tidak diubah). */
    public const TIMEZONE = 'Asia/Jakarta';

    protected $fillable = [
        'invoice_number', 'user_id', 'shift_id', 'total', 'payment_method', 'paid_amount', 'change_amount',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** Pesanan online (checkout pelanggan) yang diproses menjadi penjualan ini; null kalau transaksi langsung di kasir. */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'sale_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->payment_method] ?? $this->payment_method;
    }

    public function getLocalTimeAttribute(): Carbon
    {
        return $this->created_at->copy()->timezone(self::TIMEZONE);
    }

    public function getFormattedTotalAttribute(): string
    {
        return Product::rupiah($this->total);
    }
}
