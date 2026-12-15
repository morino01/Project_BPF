<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockAttentionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
    }

    /** Produk yang sudah "lama" ada di sistem (dibuat $age hari lalu). */
    private function product(string $name, int $stock, int $min = 10, int $age = 90): Product
    {
        $product = Product::create([
            'name' => $name, 'slug' => str($name)->slug()->toString(), 'price' => 5000,
            'stock' => $stock, 'min_stock' => $min,
        ]);
        DB::table('products')->where('id', $product->id)->update(['created_at' => now()->subDays($age), 'updated_at' => now()->subDays($age)]);

        return $product->fresh();
    }

    /** Catat penjualan $daysAgo hari lalu berisi produk itu. */
    private function sell(Product $product, int $daysAgo, bool $voided = false): Sale
    {
        $shift = Shift::firstOrCreate(['user_id' => $this->kasir->id, 'closed_at' => null], ['opened_at' => now(), 'opening_cash' => 0]);

        $sale = Sale::create([
            'invoice_number' => 'INV-'.str()->random(8), 'user_id' => $this->kasir->id, 'shift_id' => $shift->id,
            'total' => 5000, 'payment_method' => 'cash', 'paid_amount' => 5000, 'change_amount' => 0,
        ]);
        $sale->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'unit' => 'pcs',
            'pcs_per_unit' => 1, 'price' => 5000, 'quantity' => 1, 'subtotal' => 5000,
        ]);
        DB::table('sales')->where('id', $sale->id)->update([
            'created_at' => now()->subDays($daysAgo),
            'voided_at' => $voided ? now()->subDays($daysAgo) : null,
        ]);
        DB::table('sale_items')->where('sale_id', $sale->id)->update(['created_at' => now()->subDays($daysAgo)]);

        return $sale;
    }

    public function test_produk_baru_memakai_batas_minimum_bawaan_10(): void
    {
        $p = Product::create(['name' => 'Baru', 'slug' => 'baru', 'price' => 1000, 'stock' => 5]);

        $this->assertSame(10, (int) $p->min_stock);
        $this->assertSame(10, (int) $p->fresh()->min_stock);
    }

    public function test_menipis_memakai_batas_per_produk_bukan_angka_sama_untuk_semua(): void
    {
        $this->product('Pulpen Cepat Habis', 25, min: 30);   // 25 <= 30 => menipis
        $this->product('Buku Santai', 8, min: 5);            // 8 > 5    => aman
        $this->product('Lem Tanpa Batas', 3, min: 0);        // min 0    => tidak pernah menipis
        $this->product('Kertas Habis', 0, min: 10);          // habis

        $this->actingAs($this->kasir)->get(route('stock.index'))
            ->assertOk()
            ->assertViewHas('lowCount', 1)
            ->assertViewHas('outCount', 1);

        $this->actingAs($this->kasir)->get(route('stock.index', ['filter' => 'restock']))
            ->assertOk()
            ->assertSee('Pulpen Cepat Habis')
            ->assertSee('Kertas Habis')
            ->assertDontSee('Buku Santai')
            ->assertDontSee('Lem Tanpa Batas');
    }

    public function test_slow_moving_hanya_yang_ada_stok_dan_tidak_terjual_30_hari(): void
    {
        $slow = $this->product('Stabilo Mandek', 40);
        $slowOld = $this->product('Map Terjual Lama', 15);
        $fast = $this->product('Pensil Laris', 50);
        $voidOnly = $this->product('Penggaris Batal', 20);
        $this->product('Kertas Habis Tak Laku', 0);
        $this->product('Produk Baru Minggu Ini', 30, age: 5);

        $this->sell($slowOld, 45);                 // terakhir terjual 45 hari lalu => slow
        $this->sell($fast, 3);                     // terjual 3 hari lalu => tidak slow
        $this->sell($voidOnly, 2, voided: true);   // satu-satunya penjualan dibatalkan => tetap slow

        $this->actingAs($this->admin)->get(route('stock.index', ['filter' => 'slow']))
            ->assertOk()
            ->assertViewHas('slowCount', 3)
            ->assertSee('Stabilo Mandek')
            ->assertSee('Map Terjual Lama')
            ->assertSee('Penggaris Batal')
            ->assertSee('belum pernah terjual')
            ->assertDontSee('Pensil Laris')
            ->assertDontSee('Kertas Habis Tak Laku')
            ->assertDontSee('Produk Baru Minggu Ini');

        $this->assertSame(
            [$slow->id, $voidOnly->id, $slowOld->id],   // stok terbanyak di atas: 40, 20, 15
            Product::slowMoving()->orderByDesc('stock')->pluck('id')->all()
        );
    }

    public function test_dashboard_admin_menampilkan_kartu_perlu_perhatian_stok(): void
    {
        $this->product('Spidol Hampir Habis', 4);
        $this->product('Tinta Expired', 20)->forceFill(['expiry_date' => now(Sale::TIMEZONE)->addDays(5)->format('Y-m-d')])->save();
        $this->product('Isolasi Mandek', 60);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Perlu perhatian stok')
            ->assertSee('Spidol Hampir Habis')
            ->assertSee('Tinta Expired')
            ->assertSee('Isolasi Mandek');

        $attention = $response->viewData('attention');
        $this->assertSame(1, $attention['expiring']['count']);
        $this->assertSame(3, $attention['slow']['count']);   // ketiganya belum pernah terjual
        $this->assertSame(1, $attention['restock']['count']);
    }

    public function test_dashboard_tetap_aman_kalau_tidak_ada_masalah_stok(): void
    {
        $this->product('Pensil Laris', 50, min: 10)->id;
        $this->sell(Product::first(), 1);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('attention', fn ($a) => $a['restock']['count'] === 0 && $a['expiring']['count'] === 0 && $a['slow']['count'] === 0);
    }

    public function test_admin_bisa_mengubah_batas_minimum_dan_nilainya_divalidasi(): void
    {
        $product = $this->product('Lakban', 10);
        $payload = fn (mixed $min) => ['name' => 'Lakban', 'price' => 5000, 'min_stock' => $min, 'is_active' => 1];

        $this->actingAs($this->admin)->put(route('admin.products.update', $product->id), $payload(25))
            ->assertSessionHasNoErrors();
        $this->assertSame(25, (int) $product->fresh()->min_stock);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product->id), $payload(-1))
            ->assertSessionHasErrors('min_stock');
        $this->actingAs($this->admin)->put(route('admin.products.update', $product->id), $payload('abc'))
            ->assertSessionHasErrors('min_stock');
        $this->actingAs($this->admin)->put(route('admin.products.update', $product->id), $payload(''))
            ->assertSessionHasErrors('min_stock');
        $this->assertSame(25, (int) $product->fresh()->min_stock);
    }

    public function test_produk_baru_lewat_form_menyimpan_batas_minimum(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Penghapus', 'price' => 2000, 'stock' => 50, 'min_stock' => 12, 'is_active' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(12, (int) Product::where('name', 'Penghapus')->value('min_stock'));
    }
}
