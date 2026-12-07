<?php

namespace App\Models;

use App\Models\Concerns\HasImageUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasImageUrl;

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'discount_percent', 'stock',
        'weight', 'image', 'is_featured', 'rating', 'reviews_count',
    ];

    protected $casts = [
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

    // URL produk memakai slug: /shop/jeruk-pontianak-1-kg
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
