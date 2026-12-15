<?php

namespace App\Models;

use App\Models\Concerns\HasImageUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasImageUrl;

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'discount_percent', 'stock', 'min_stock',
        'shelf_location', 'storage_location', 'expiry_date', 'weight', 'image', 'is_featured', 'rating', 'reviews_count',
    ];

    /** Barang dianggap "segera expired" kalau kedaluwarsa dalam sekian hari ke depan. */
    public const EXPIRY_WARN_DAYS = 30;

    /** Batas stok minimum bawaan (pcs) untuk produk baru. Bisa diubah per produk. */
    public const DEFAULT_MIN_STOCK = 10;

    /** Barang "slow-moving" = masih ada stok tapi tidak terjual dalam sekian hari terakhir. */
    public const SLOW_MOVING_DAYS = 30;

    protected $attributes = [
        'min_stock' => self::DEFAULT_MIN_STOCK,
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'last_sold_at' => 'datetime',
        'is_featured' => 'boolean',
        'rating'      => 'float',
        'weight'      => 'float',
    ];

    protected static function booted(): void
    {
        // Produk nonaktif (is_active = false) disembunyikan dari SEMUA query: toko pelanggan, keranjang, kasir.
        // Halaman admin memakai Product::withoutGlobalScope('active') untuk melihat semuanya.
        static::addGlobalScope('active', fn (Builder $query) => $query->where('products.is_active', true));

        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name).'-'.Str::lower(Str::random(4));
            }
        });
    }

    // URL produk memakai slug: /shop/ballpen
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOnSale(Builder $query): Builder
    {
        return $query->where('discount_percent', '>', 0);
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->discount_percent > 0;
    }

    public function getFinalPriceAttribute(): int
    {
        return (int) round($this->price * (100 - $this->discount_percent) / 100);
    }

    public function getFormattedPriceAttribute(): string
    {
        return self::rupiah($this->final_price);
    }

    public function getFormattedOriginalPriceAttribute(): string
    {
        return self::rupiah($this->price);
    }

    public function getFormattedWeightAttribute(): string
    {
        return $this->weight
            ? rtrim(rtrim(number_format($this->weight, 2, '.', ''), '0'), '.').' kg'
            : '-';
    }

    /* ---------- Pcs & Pack ----------
     * "price" = harga per PCS. Pack (opsional) = pack_size pcs dengan harga pack_price.
     * Stok selalu dalam pcs. Diskon (%) berlaku untuk kedua harga.
     */

    public function getHasPackAttribute(): bool
    {
        return (int) $this->pack_price > 0 && (int) $this->pack_size > 1;
    }

    public function getFinalPackPriceAttribute(): int
    {
        return (int) round($this->pack_price * (100 - $this->discount_percent) / 100);
    }

    public function getFormattedPackPriceAttribute(): string
    {
        return self::rupiah($this->final_pack_price);
    }

    /* ---------- Pemantauan stok ---------- */

    /** Stok sudah di batas minimum produk atau di bawahnya (termasuk yang habis): perlu restock. */
    public function scopeNeedsRestock(Builder $query): Builder
    {
        return $query->whereColumn('products.stock', '<=', 'products.min_stock');
    }

    /** Stok habis. */
    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('products.stock', '<=', 0);
    }

    /** Menipis: masih ada stok tapi sudah di batas minimum produk atau di bawahnya. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('products.stock', '>', 0)->whereColumn('products.stock', '<=', 'products.min_stock');
    }

    /** Masih ada stok dan sudah lewat tanggal kedaluwarsa. */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('products.stock', '>', 0)
            ->whereNotNull('products.expiry_date')
            ->where('products.expiry_date', '<', self::todayLocal());
    }

    /** Masih ada stok dan kedaluwarsa dalam EXPIRY_WARN_DAYS hari ke depan (hari ini ikut). */
    public function scopeExpiringSoon(Builder $query): Builder
    {
        $limit = now(Sale::TIMEZONE)->addDays(self::EXPIRY_WARN_DAYS)->format('Y-m-d');

        return $query->where('products.stock', '>', 0)
            ->whereNotNull('products.expiry_date')
            ->where('products.expiry_date', '>=', self::todayLocal())
            ->where('products.expiry_date', '<=', $limit);
    }

    /** Sudah lewat ATAU segera kedaluwarsa (masih ada stok). */
    public function scopeExpiredOrSoon(Builder $query): Builder
    {
        $limit = now(Sale::TIMEZONE)->addDays(self::EXPIRY_WARN_DAYS)->format('Y-m-d');

        return $query->where('products.stock', '>', 0)
            ->whereNotNull('products.expiry_date')
            ->where('products.expiry_date', '<=', $limit);
    }

    /**
     * Slow-moving: masih ada stok, produknya sudah lebih dari SLOW_MOVING_DAYS hari ada di sistem,
     * dan tidak ada penjualan (yang tidak dibatalkan) dalam rentang itu.
     */
    public function scopeSlowMoving(Builder $query): Builder
    {
        $cutoff = now()->subDays(self::SLOW_MOVING_DAYS);

        return $query->where('products.stock', '>', 0)
            ->where('products.created_at', '<=', $cutoff)
            ->whereNotExists(function ($sub) use ($cutoff) {
                $sub->selectRaw('1')
                    ->from('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->whereColumn('sale_items.product_id', 'products.id')
                    ->whereNull('sales.voided_at')
                    ->where('sales.created_at', '>=', $cutoff);
            });
    }

    /** Tambahkan kolom last_sold_at (penjualan terakhir yang tidak dibatalkan) ke hasil query. */
    public function scopeWithLastSold(Builder $query): Builder
    {
        return $query->addSelect(['last_sold_at' => DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereColumn('sale_items.product_id', 'products.id')
            ->whereNull('sales.voided_at')
            ->selectRaw('MAX(sales.created_at)')]);
    }

    /** Stok menipis (di batas minimum produk atau di bawahnya, tapi belum habis). */
    public function getIsLowStockAttribute(): bool
    {
        return (int) $this->stock > 0 && (int) $this->stock <= (int) $this->min_stock;
    }

    /** Tanggal hari ini (zona toko) dalam bentuk Y-m-d, patokan hitungan kedaluwarsa. */
    public static function todayLocal(): string
    {
        return now(Sale::TIMEZONE)->format('Y-m-d');
    }

    /** Sisa hari sampai kedaluwarsa (negatif = sudah lewat); null kalau produk tidak punya tanggal kedaluwarsa. */
    public function getDaysToExpiryAttribute(): ?int
    {
        if ($this->expiry_date === null) {
            return null;
        }

        $today = Carbon::createFromFormat('!Y-m-d', self::todayLocal());
        $expiry = Carbon::createFromFormat('!Y-m-d', $this->expiry_date->format('Y-m-d'));

        return (int) $today->diffInDays($expiry, false);
    }

    /** 'expired' | 'soon' | null (aman atau tanpa tanggal). */
    public function getExpiryStatusAttribute(): ?string
    {
        $days = $this->days_to_expiry;

        return match (true) {
            $days === null                        => null,
            $days < 0                             => 'expired',
            $days <= self::EXPIRY_WARN_DAYS       => 'soon',
            default                               => null,
        };
    }

    /** Satuan yang boleh dijual untuk produk ini: pcs selalu, pack hanya kalau diatur. */
    public function supportsUnit(string $unit): bool
    {
        return $unit === 'pcs' || ($unit === 'pack' && $this->has_pack);
    }

    /** Berapa pcs (potongan stok) dalam 1 satuan. */
    public function pcsPer(string $unit): int
    {
        return $unit === 'pack' ? max(1, (int) $this->pack_size) : 1;
    }

    /** Harga jual (setelah diskon) per 1 satuan. */
    public function unitPrice(string $unit): int
    {
        return $unit === 'pack' ? $this->final_pack_price : $this->final_price;
    }

    public function unitLabel(string $unit): string
    {
        return $unit === 'pack' ? 'Pack (isi '.(int) $this->pack_size.' pcs)' : 'Pcs';
    }

    public static function rupiah(int|float $value): string
    {
        return 'Rp'.number_format($value, 0, ',', '.');
    }
}
