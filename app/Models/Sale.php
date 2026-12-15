<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    protected $casts = [
        'voided_at' => 'datetime',
    ];

    /** Hanya transaksi yang tidak dibatalkan (dipakai semua laporan, omzet, dan hitungan kas). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull($query->getModel()->getTable().'.voided_at');
    }

    public function getIsVoidedAttribute(): bool
    {
        return $this->voided_at !== null;
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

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

    /**
     * Batalkan transaksi: stok barang dikembalikan, transaksi ditandai BATAL (tidak dihapus)
     * dan tidak lagi dihitung di omzet, laporan, maupun kas shift.
     *
     * Hanya boleh selama shift transaksi ini masih berjalan, karena setelah shift ditutup
     * hitungan kas laci sudah dikunci.
     */
    public function voidBy(User $user, string $reason): void
    {
        DB::transaction(function () use ($user, $reason) {
            $sale = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

            if ($sale->voided_at !== null) {
                throw ValidationException::withMessages(['reason' => 'Transaksi ini sudah dibatalkan.']);
            }

            if ($sale->shift_id !== null) {
                $shift = Shift::find($sale->shift_id);

                if ($shift && $shift->closed_at !== null) {
                    throw ValidationException::withMessages([
                        'reason' => 'Shift transaksi ini sudah ditutup, jadi kas laci sudah dikunci dan transaksi tidak bisa dibatalkan.',
                    ]);
                }
            }

            // kembalikan stok (dalam pcs); produk yang sudah dihapus dilewati
            $pcsByProduct = [];
            foreach ($sale->items as $item) {
                if ($item->product_id) {
                    $pcsByProduct[$item->product_id] = ($pcsByProduct[$item->product_id] ?? 0)
                        + ((int) $item->quantity * max(1, (int) $item->pcs_per_unit));
                }
            }

            $products = Product::withoutGlobalScopes()->whereIn('id', array_keys($pcsByProduct))->lockForUpdate()->get()->keyBy('id');

            foreach ($pcsByProduct as $productId => $pcs) {
                $product = $products->get($productId);

                if (! $product) {
                    continue;
                }

                $before = (int) $product->stock;
                $product->forceFill(['stock' => $before + $pcs])->save();

                StockMovement::create([
                    'product_id'   => $productId,
                    'user_id'      => $user->id,
                    'type'         => 'in',
                    'quantity'     => $pcs,
                    'stock_before' => $before,
                    'stock_after'  => $before + $pcs,
                    'note'         => mb_substr('Batal '.$sale->invoice_number.': '.$reason, 0, 150),
                ]);
            }

            $sale->forceFill([
                'voided_at'   => now(),
                'voided_by'   => $user->id,
                'void_reason' => $reason,
            ])->save();
        });

        $this->refresh();
    }
}
