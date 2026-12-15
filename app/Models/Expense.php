<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Expense extends Model
{
    public const CATEGORIES = [
        'supplier'     => 'Bayar supplier',
        'operasional'  => 'Operasional (listrik, air, internet)',
        'perlengkapan' => 'Perlengkapan toko',
        'konsumsi'     => 'Konsumsi / makan',
        'transport'    => 'Transport / bensin',
        'gaji'         => 'Gaji / upah',
        'lainnya'      => 'Lainnya',
    ];

    /** cash = diambil dari laci kas (ikut hitungan shift); other = dari rekening/pemilik (tidak ikut). */
    public const SOURCES = [
        'cash'  => 'Kas laci',
        'other' => 'Rekening / lainnya',
    ];

    protected $fillable = [
        'user_id', 'shift_id', 'supplier_bill_id', 'category', 'source', 'amount', 'note',
        'voided_at', 'voided_by', 'void_reason',
    ];

    protected $casts = [
        'voided_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(SupplierBill::class, 'supplier_bill_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function getIsVoidedAttribute(): bool
    {
        return $this->voided_at !== null;
    }

    public function getLocalTimeAttribute(): Carbon
    {
        return $this->created_at->copy()->timezone(Sale::TIMEZONE);
    }

    public function getFormattedAmountAttribute(): string
    {
        return Product::rupiah($this->amount);
    }
}
