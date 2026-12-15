<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class SupplierBill extends Model
{
    protected $fillable = [
        'supplier_name', 'invoice_number', 'amount', 'due_date', 'note',
        'status', 'paid_at', 'paid_by', 'created_by',
    ];

    protected $casts = [
        'due_date' => 'date',
        'paid_at'  => 'datetime',
    ];

    public function expense(): HasOne
    {
        return $this->hasOne(Expense::class, 'supplier_bill_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function getFormattedAmountAttribute(): string
    {
        return Product::rupiah($this->amount);
    }

    /** Selisih hari ke jatuh tempo menurut tanggal toko: negatif = sudah lewat. */
    public function getDaysLeftAttribute(): int
    {
        $due = Carbon::createFromFormat('!Y-m-d', $this->due_date->format('Y-m-d'), Sale::TIMEZONE);

        return (int) now(Sale::TIMEZONE)->startOfDay()->diffInDays($due, false);
    }

    /** Teks & tingkat urgensi untuk ditampilkan. level: late | soon | ok | paid */
    public function getDueStatusAttribute(): array
    {
        if ($this->status === 'paid') {
            return ['label' => 'Lunas', 'level' => 'paid'];
        }

        $days = $this->days_left;

        return match (true) {
            $days < 0   => ['label' => 'Terlambat '.abs($days).' hari', 'level' => 'late'],
            $days === 0 => ['label' => 'Jatuh tempo hari ini', 'level' => 'late'],
            $days <= 7  => ['label' => 'H-'.$days, 'level' => 'soon'],
            default     => ['label' => $days.' hari lagi', 'level' => 'ok'],
        };
    }
}
