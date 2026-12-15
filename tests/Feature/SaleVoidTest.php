<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleVoidTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kasir;
    private Shift $shift;
    private Product $pen;
    private Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->kasir = User::factory()->create(['role' => 'kasir']);
        $this->shift = Shift::create(['user_id' => $this->kasir->id, 'opened_at' => now(), 'opening_cash' => 50000]);

        // stok awal 100 pcs; transaksi ini menjual 2 pack (isi 12) + 3 pcs = 27 pcs => sisa 73
        $this->pen = Product::create(['name' => 'Pulpen', 'slug' => 'pulpen', 'price' => 3000, 'stock' => 73]);

        $this->sale = Sale::create([
            'invoice_number' => 'INV-V1', 'user_id' => $this->kasir->id, 'shift_id' => $this->shift->id,
            'total' => 80000, 'payment_method' => 'cash', 'paid_amount' => 80000, 'change_amount' => 0,
        ]);
        $this->sale->items()->createMany([
            ['product_id' => $this->pen->id, 'product_name' => 'Pulpen', 'unit' => 'pack', 'pcs_per_unit' => 12, 'price' => 35000, 'quantity' => 2, 'subtotal' => 70000],
            ['product_id' => $this->pen->id, 'product_name' => 'Pulpen', 'unit' => 'pcs', 'pcs_per_unit' => 1, 'price' => 3000, 'quantity' => 3, 'subtotal' => 9000],
        ]);
    }

    public function test_void_mengembalikan_stok_dan_mencatat_riwayat(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.sales.void', $this->sale), ['reason' => 'Salah input barang'])
            ->assertRedirect(route('admin.sales.show', $this->sale))
            ->assertSessionHas('success');

        $this->assertSame(100, (int) $this->pen->fresh()->stock);

        $this->sale->refresh();
        $this->assertNotNull($this->sale->voided_at);
        $this->assertSame($this->admin->id, (int) $this->sale->voided_by);
        $this->assertSame('Salah input barang', $this->sale->void_reason);

        $move = StockMovement::where('product_id', $this->pen->id)->first();
        $this->assertSame('in', $move->type);
        $this->assertSame(27, (int) $move->quantity);
        $this->assertSame(73, (int) $move->stock_before);
        $this->assertSame(100, (int) $move->stock_after);
        $this->assertStringContainsString('INV-V1', $move->note);
    }

    public function test_alasan_wajib_dan_tanpa_alasan_tidak_ada_yang_berubah(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.sales.void', $this->sale), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertNull($this->sale->fresh()->voided_at);
        $this->assertSame(73, (int) $this->pen->fresh()->stock);
    }

    public function test_kasir_tidak_boleh_membatalkan(): void
    {
        $this->actingAs($this->kasir)
            ->post(route('admin.sales.void', $this->sale), ['reason' => 'coba-coba'])
            ->assertForbidden();

        $this->assertNull($this->sale->fresh()->voided_at);
    }

    public function test_tidak_bisa_dibatalkan_dua_kali_stok_tidak_dobel(): void
    {
        $this->actingAs($this->admin)->post(route('admin.sales.void', $this->sale), ['reason' => 'salah']);
        $this->actingAs($this->admin)
            ->post(route('admin.sales.void', $this->sale), ['reason' => 'salah lagi'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(100, (int) $this->pen->fresh()->stock);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_tidak_bisa_dibatalkan_setelah_shift_ditutup(): void
    {
        $this->shift->forceFill(['closed_at' => now(), 'closed_by' => $this->kasir->id, 'closing_cash' => 0])->save();

        $this->actingAs($this->admin)
            ->post(route('admin.sales.void', $this->sale), ['reason' => 'terlambat'])
            ->assertSessionHasErrors('reason');

        $this->assertNull($this->sale->fresh()->voided_at);
        $this->assertSame(73, (int) $this->pen->fresh()->stock);
    }

    public function test_transaksi_batal_tidak_dihitung_di_kas_shift_dan_laporan(): void
    {
        // transaksi kedua yang tetap sah
        Sale::create([
            'invoice_number' => 'INV-V2', 'user_id' => $this->kasir->id, 'shift_id' => $this->shift->id,
            'total' => 20000, 'payment_method' => 'cash', 'paid_amount' => 20000, 'change_amount' => 0,
        ]);

        $before = $this->shift->summary();
        $this->assertSame(100000, $before['sales_total']);
        $this->assertSame(150000, $before['expected']);

        $this->actingAs($this->admin)->post(route('admin.sales.void', $this->sale), ['reason' => 'salah']);

        $after = $this->shift->summary();
        $this->assertSame(1, $after['trx']);
        $this->assertSame(20000, $after['sales_total']);
        $this->assertSame(70000, $after['expected']); // 50.000 + 20.000

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.cashflow'))->assertOk();
        $this->actingAs($this->kasir)->get(route('kasir.history'))
            ->assertOk()
            ->assertViewHas('todayCount', 1)
            ->assertViewHas('todayTotal', 20000);

        // daftar penjualan admin: batal tetap tampil (ditandai), tapi omzet hanya yang sah
        $this->actingAs($this->admin)->get(route('admin.sales'))
            ->assertOk()
            ->assertViewHas('count', 1)
            ->assertViewHas('revenue', 20000)
            ->assertSee('BATAL');
    }

    public function test_detail_transaksi_batal_menampilkan_alasan(): void
    {
        $this->actingAs($this->admin)->post(route('admin.sales.void', $this->sale), ['reason' => 'Salah input barang']);

        $this->actingAs($this->admin)->get(route('admin.sales.show', $this->sale))
            ->assertOk()
            ->assertSee('Salah input barang')
            ->assertDontSee('Batalkan transaksi');
    }
}
