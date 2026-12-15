<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpiryAndStockReasonTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $name, int $stock = 20, ?string $expiry = null): Product
    {
        return Product::create([
            'name' => $name, 'slug' => str($name)->slug()->toString(), 'price' => 5000,
            'stock' => $stock, 'expiry_date' => $expiry,
        ]);
    }

    private function days(int $n): string
    {
        return now(Sale::TIMEZONE)->addDays($n)->format('Y-m-d');
    }

    public function test_status_kedaluwarsa_dihitung_dari_tanggal(): void
    {
        $this->assertNull($this->product('Tanpa', 5, null)->expiry_status);
        $this->assertSame('expired', $this->product('Lewat', 5, $this->days(-1))->expiry_status);
        $this->assertSame('soon', $this->product('Hari ini', 5, $this->days(0))->expiry_status);
        $this->assertSame('soon', $this->product('Batas', 5, $this->days(30))->expiry_status);
        $this->assertNull($this->product('Jauh', 5, $this->days(31))->expiry_status);
    }

    public function test_daftar_segera_expired_hanya_yang_masih_ada_stok(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $this->product('Lem Lewat', 5, $this->days(-3));
        $this->product('Tinta Dekat', 5, $this->days(10));
        $this->product('Pensil Jauh', 5, $this->days(200));
        $this->product('Spidol Tanpa Tanggal', 5, null);
        $this->product('Kertas Expired Habis', 0, $this->days(-5));

        $this->actingAs($kasir)->get(route('stock.index', ['filter' => 'expiring']))
            ->assertOk()
            ->assertViewHas('soonCount', 1)
            ->assertViewHas('expiredCount', 1)
            ->assertSeeInOrder(['Lem Lewat', 'Tinta Dekat'])
            ->assertDontSee('Pensil Jauh')
            ->assertDontSee('Spidol Tanpa Tanggal')
            ->assertDontSee('Kertas Expired Habis');
    }

    public function test_admin_bisa_mengisi_dan_mengosongkan_tanggal_kedaluwarsa(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = $this->product('Lakban', 10);

        $payload = fn (?string $expiry) => [
            'name' => 'Lakban', 'price' => 5000, 'min_stock' => 10, 'expiry_date' => $expiry, 'is_active' => 1,
        ];

        $this->actingAs($admin)->put(route('admin.products.update', $product->id), $payload('2027-03-31'))
            ->assertSessionHasNoErrors();
        $this->assertSame('2027-03-31', $product->fresh()->expiry_date->format('Y-m-d'));

        $this->actingAs($admin)->put(route('admin.products.update', $product->id), $payload('bukan-tanggal'))
            ->assertSessionHasErrors('expiry_date');

        $this->actingAs($admin)->put(route('admin.products.update', $product->id), $payload(null))
            ->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->expiry_date);
    }

    public function test_mengurangi_stok_wajib_memilih_alasan(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $product = $this->product('Penghapus', 20);

        $this->actingAs($kasir)->post(route('stock.adjust', $product->id), ['type' => 'out', 'quantity' => 3])
            ->assertSessionHasErrors('reason');
        $this->actingAs($kasir)->post(route('stock.adjust', $product->id), ['type' => 'out', 'quantity' => 3, 'reason' => 'ngawur'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(20, (int) $product->fresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_pengurangan_dengan_alasan_tersimpan_dan_catatan_opsional(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $product = $this->product('Penghapus', 20);

        $this->actingAs($kasir)->post(route('stock.adjust', $product->id), ['type' => 'out', 'quantity' => 4, 'reason' => 'damaged'])
            ->assertSessionHasNoErrors();

        $this->assertSame(16, (int) $product->fresh()->stock);

        $move = StockMovement::first();
        $this->assertSame('out', $move->type);
        $this->assertSame('damaged', $move->reason);
        $this->assertSame('Rusak', $move->reason_label);
        $this->assertNull($move->note);
    }

    public function test_menambah_stok_tidak_butuh_alasan_dan_alasan_diabaikan(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $product = $this->product('Penghapus', 20);

        $this->actingAs($kasir)->post(route('stock.adjust', $product->id), ['type' => 'in', 'quantity' => 5, 'reason' => 'lost'])
            ->assertSessionHasNoErrors();

        $this->assertSame(25, (int) $product->fresh()->stock);
        $this->assertNull(StockMovement::first()->reason);
    }

    public function test_riwayat_menampilkan_ringkasan_barang_terbuang_per_alasan(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $product = $this->product('Penghapus', 100);

        foreach ([['expired', 10], ['expired', 5], ['lost', 2]] as [$reason, $qty]) {
            $this->actingAs($kasir)->post(route('stock.adjust', $product->id), ['type' => 'out', 'quantity' => $qty, 'reason' => $reason]);
        }

        $this->actingAs($kasir)->get(route('stock.history'))
            ->assertOk()
            ->assertSee('Kedaluwarsa')
            ->assertSee('15 pcs')
            ->assertSee('2 pcs');
    }
}
