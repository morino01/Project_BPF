<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Shift kasir: buka (hitung uang di laci), tutup (hitung uang fisik, selisih otomatis).
 * Kasir membuka/menutup shift; admin hanya melihat riwayat.
 *
 * Tutup shift "buta": kasir tidak melihat kas seharusnya, penjualan tunai, maupun
 * pengeluaran kas sebelum mengisi uang fisik. Angka itu baru terbuka setelah form dikirim.
 */
class ShiftController extends Controller
{
    /** Halaman shift kasir: buka shift kalau belum ada, atau rangkuman + form tutup kalau sedang berjalan. */
    public function show()
    {
        $shift = Shift::with('cashier')->whereNull('closed_at')->latest('opened_at')->first();

        return view('kasir.shift', [
            'shift'            => $shift,
            // hanya angka yang aman untuk kasir (tanpa total tunai/kas seharusnya)
            'summary'          => $shift ? $this->blindSummary($shift) : null,
            // uang awal shift baru disarankan = uang akhir shift sebelumnya (serah terima)
            'suggestedOpening' => $shift ? 0 : (int) (Shift::whereNotNull('closed_at')->latest('closed_at')->value('closing_cash') ?? 0),
            'recent'           => Shift::with('cashier')->whereNotNull('closed_at')->latest('closed_at')->limit(5)->get(),
        ]);
    }

    /** Rangkuman untuk layar kasir: jumlah transaksi per metode saja, nominal tunai disembunyikan. */
    private function blindSummary(Shift $shift): array
    {
        $full = $shift->summary();

        return [
            'trx'       => $full['trx'],
            'by_method' => $full['by_method']->map(fn ($row, $method) => [
                'trx'     => (int) $row->trx,
                // QRIS/transfer tidak masuk laci, jadi aman ditampilkan; tunai disembunyikan
                'revenue' => $method === 'cash' ? null : (int) $row->revenue,
            ]),
        ];
    }

    public function open(Request $request)
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0', 'max:999999999'],
            'note'         => ['nullable', 'string', 'max:200'],
        ], [
            'opening_cash.required' => 'Isi uang awal di laci (isi 0 kalau kosong).',
            'opening_cash.integer'  => 'Uang awal harus berupa angka.',
            'opening_cash.max'      => 'Nominal uang awal terlalu besar.',
        ]);

        DB::transaction(function () use ($data, $request) {
            if (Shift::current()) {
                throw ValidationException::withMessages([
                    'opening_cash' => 'Sudah ada shift yang sedang berjalan. Tutup dulu sebelum membuka yang baru.',
                ]);
            }

            $previous = Shift::whereNotNull('closed_at')->latest('closed_at')->first();

            Shift::create([
                'user_id'               => $request->user()->id,
                'opened_at'             => now(),
                'opening_cash'          => (int) $data['opening_cash'],
                'previous_closing_cash' => $previous?->closing_cash,
                'note'                  => $data['note'] ?? null,
            ]);
        });

        return redirect()->route('kasir.index')->with('success', 'Shift dibuka. Selamat bekerja!');
    }

    public function close(Request $request)
    {
        $data = $request->validate([
            'closing_cash' => ['required', 'integer', 'min:0', 'max:999999999'],
            'note'         => ['nullable', 'string', 'max:200'],
        ], [
            'closing_cash.required' => 'Isi jumlah uang fisik yang ada di laci.',
            'closing_cash.integer'  => 'Uang di laci harus berupa angka.',
            'closing_cash.max'      => 'Nominal uang terlalu besar.',
        ]);

        [$shift, $difference] = DB::transaction(function () use ($data, $request) {
            $shift = Shift::whereNull('closed_at')->lockForUpdate()->latest('opened_at')->first();

            if (! $shift) {
                throw ValidationException::withMessages([
                    'closing_cash' => 'Tidak ada shift yang sedang berjalan.',
                ]);
            }

            $summary = $shift->summary();
            $difference = (int) $data['closing_cash'] - $summary['expected'];

            $shift->forceFill([
                'closed_at'     => now(),
                'closed_by'     => $request->user()->id,
                'closing_cash'  => (int) $data['closing_cash'],
                'cash_sales'    => $summary['cash_sales'],
                'cash_expenses' => $summary['cash_expenses'],
                'expected_cash' => $summary['expected'],
                'difference'    => $difference,
                'note'          => $data['note'] ?? $shift->note,
            ])->save();

            return [$shift, $difference];
        });

        $message = match (true) {
            $difference === 0 => 'Shift ditutup. Kas pas, tidak ada selisih.',
            $difference > 0   => 'Shift ditutup. Kas LEBIH '.Product::rupiah($difference).' dari catatan.',
            default           => 'Shift ditutup. Kas KURANG '.Product::rupiah(abs($difference)).' dari catatan.',
        };

        return redirect()->route('kasir.shift')->with($difference === 0 ? 'success' : 'error', $message);
    }

    /** Admin: riwayat semua shift beserta selisihnya. */
    public function history()
    {
        return view('admin.shifts', [
            'shifts' => Shift::with(['cashier', 'closer'])->latest('opened_at')->paginate(15),
            'open'   => Shift::with('cashier')->whereNull('closed_at')->latest('opened_at')->first(),
        ]);
    }
}
