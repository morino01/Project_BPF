<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftBlindCloseTest extends TestCase
{
    use RefreshDatabase;

    private function openShiftWithActivity(User $kasir): Shift
    {
        $shift = Shift::create(['user_id' => $kasir->id, 'opened_at' => now(), 'opening_cash' => 100000]);

        Sale::create([
            'invoice_number' => 'INV-T1', 'user_id' => $kasir->id, 'shift_id' => $shift->id,
            'total' => 123456, 'payment_method' => 'cash', 'paid_amount' => 123456, 'change_amount' => 0,
        ]);
        Sale::create([
            'invoice_number' => 'INV-T2', 'user_id' => $kasir->id, 'shift_id' => $shift->id,
            'total' => 77000, 'payment_method' => 'qris', 'paid_amount' => 77000, 'change_amount' => 0,
        ]);
        Expense::create([
            'user_id' => $kasir->id, 'shift_id' => $shift->id, 'category' => 'operasional',
            'source' => 'cash', 'amount' => 13579, 'note' => 'Beli lakban',
        ]);

        return $shift;
    }

    public function test_layar_tutup_shift_tidak_menampilkan_kas_seharusnya_atau_total_tunai(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $this->openShiftWithActivity($kasir);

        $html = $this->actingAs($kasir)->get(route('kasir.shift'))->assertOk()->getContent();

        // kas seharusnya = 100.000 + 123.456 - 13.579 = 209.877
        $this->assertStringNotContainsString('209.877', $html);
        $this->assertStringNotContainsString('123.456', $html);
        $this->assertStringNotContainsString('13.579', $html);
        $this->assertStringNotContainsString('Kas seharusnya', $html);
        $this->assertStringNotContainsString('data-expected', $html);
        $this->assertStringNotContainsString('diff-box', $html);

        // yang boleh terlihat: kas awal, jumlah transaksi, nominal non-tunai
        $this->assertStringContainsString('100.000', $html);
        $this->assertStringContainsString('77.000', $html);
        $this->assertStringContainsString('disembunyikan', $html);
    }

    public function test_selisih_tetap_dihitung_server_dan_tersimpan_saat_tutup(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $shift = $this->openShiftWithActivity($kasir);

        $this->actingAs($kasir)
            ->post(route('kasir.shift.close'), ['closing_cash' => 209000])
            ->assertRedirect(route('kasir.shift'))
            ->assertSessionHas('error');

        $shift->refresh();
        $this->assertNotNull($shift->closed_at);
        $this->assertSame(209877, (int) $shift->expected_cash);
        $this->assertSame(-877, (int) $shift->difference);
    }

    public function test_setelah_ditutup_hasil_dan_kas_seharusnya_baru_terlihat(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $this->openShiftWithActivity($kasir);

        $this->actingAs($kasir)->post(route('kasir.shift.close'), ['closing_cash' => 209877]);

        $this->actingAs($kasir)->get(route('kasir.shift'))
            ->assertOk()
            ->assertSee('209.877')
            ->assertSee('Pas');
    }
}
