<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Shift extends Model
{
    protected $fillable = [
        'user_id', 'opened_at', 'opening_cash', 'previous_closing_cash',
        'closed_at', 'closed_by', 'closing_cash', 'cash_sales', 'cash_expenses',
        'expected_cash', 'difference', 'note',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /** Shift yang sedang berjalan (hanya boleh satu: satu laci kas). */
    public static function current(): ?self
    {
        return static::whereNull('closed_at')->latest('opened_at')->first();
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->closed_at === null;
    }

    public function getLocalOpenedAtAttribute(): Carbon
    {
        return $this->opened_at->copy()->timezone(Sale::TIMEZONE);
    }

    public function getLocalClosedAtAttribute(): ?Carbon
    {
        return $this->closed_at?->copy()->timezone(Sale::TIMEZONE);
    }

    /**
     * Rangkuman uang shift ini, dihitung dari penjualan (yang tidak dibatalkan) & pengeluaran yang tertaut.
     * Kas seharusnya = kas awal + penjualan TUNAI - pengeluaran dari KAS LACI (yang belum dibatalkan).
     */
    public function summary(): array
    {
        $byMethod = $this->sales()
            ->active()
            ->selectRaw('payment_method, COUNT(*) as trx, COALESCE(SUM(total), 0) as revenue')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $cashSales = (int) ($byMethod->get('cash')->revenue ?? 0);
        $cashExpenses = (int) $this->expenses()->where('source', 'cash')->whereNull('voided_at')->sum('amount');

        return [
            'by_method'     => $byMethod,
            'trx'           => (int) $byMethod->sum('trx'),
            'sales_total'   => (int) $byMethod->sum('revenue'),
            'cash_sales'    => $cashSales,
            'cash_expenses' => $cashExpenses,
            'expected'      => (int) $this->opening_cash + $cashSales - $cashExpenses,
        ];
    }
}
