<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pencatatan pengeluaran kas. Kasir & admin boleh mencatat; hanya admin yang boleh MEMBATALKAN
 * (data tidak dihapus, alasan pembatalan tersimpan) supaya jejaknya tetap utuh.
 */
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from'     => ['nullable', 'date_format:Y-m-d'],
            'to'       => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'category' => ['nullable', Rule::in(array_keys(Expense::CATEGORIES))],
        ], [
            'from.date_format'  => 'Format tanggal awal tidak valid.',
            'to.date_format'    => 'Format tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $query = Expense::query()
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $this->localDay($from)->startOfDay()->timezone(config('app.timezone'))))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $this->localDay($to)->endOfDay()->timezone(config('app.timezone'))))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category));

        // hitung total SEBELUM query diberi ORDER BY (SUM + ORDER BY ditolak MySQL mode ketat)
        $total = (int) (clone $query)->whereNull('voided_at')->sum('amount');

        return view('expenses.index', $this->context($request) + [
            'expenses'   => $query->with(['user', 'voider'])->latest()->paginate(15)->withQueryString(),
            'total'      => $total,
            'filters'    => $filters,
            'shift'      => Shift::current(),
            'categories' => Expense::CATEGORIES,
            'sources'    => Expense::SOURCES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Expense::CATEGORIES))],
            'source'   => ['required', Rule::in(array_keys(Expense::SOURCES))],
            'amount'   => ['required', 'integer', 'min:1', 'max:100000000'],
            'note'     => ['required', 'string', 'max:200'],
        ], [
            'category.required' => 'Pilih kategori pengeluaran.',
            'source.required'   => 'Pilih sumber uang.',
            'amount.required'   => 'Jumlah wajib diisi.',
            'amount.integer'    => 'Jumlah harus berupa angka bulat (Rupiah).',
            'amount.min'        => 'Jumlah minimal Rp1.',
            'amount.max'        => 'Jumlah terlalu besar.',
            'note.required'     => 'Tulis keterangan (untuk apa uang ini keluar) supaya bisa ditelusuri.',
        ]);

        $shift = Shift::current();

        // Uang dari laci hanya masuk hitungan kalau ada shift yang berjalan
        if ($data['source'] === 'cash' && ! $shift) {
            throw ValidationException::withMessages([
                'source' => 'Belum ada shift yang berjalan. Pengeluaran dari kas laci hanya bisa dicatat setelah shift dibuka (menu Shift).',
            ]);
        }

        Expense::create([
            'user_id'  => $request->user()->id,
            'shift_id' => $shift?->id,
            'category' => $data['category'],
            'source'   => $data['source'],
            'amount'   => (int) $data['amount'],
            'note'     => $data['note'],
        ]);

        return back()->with('success', 'Pengeluaran '.Product::rupiah((int) $data['amount']).' berhasil dicatat.');
    }

    /** Admin: batalkan pengeluaran yang salah catat (tidak dihapus; alasan wajib). */
    public function void(Request $request, int $id)
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:150'],
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $expense = Expense::findOrFail($id);

        if ($expense->is_voided) {
            return back()->with('error', 'Pengeluaran ini sudah dibatalkan.');
        }

        if ($expense->supplier_bill_id) {
            return back()->with('error', 'Pengeluaran ini berasal dari pembayaran tagihan supplier, jadi tidak bisa dibatalkan dari sini.');
        }

        $expense->forceFill([
            'voided_at'   => now(),
            'voided_by'   => $request->user()->id,
            'void_reason' => $request->input('reason'),
        ])->save();

        return back()->with('success', 'Pengeluaran dibatalkan.');
    }

    private function localDay(string $date): Carbon
    {
        return Carbon::createFromFormat('!Y-m-d', $date, Sale::TIMEZONE);
    }

    /** Layout & breadcrumb mengikuti role yang sedang membuka halaman. */
    private function context(Request $request): array
    {
        $admin = $request->user()->role === 'admin';

        return [
            'layout' => $admin ? 'layouts.admin' : 'layouts.kasir',
            'admin'  => $admin,
            'parent' => $admin
                ? ['url' => route('admin.dashboard'), 'label' => 'Dashboard']
                : ['url' => route('kasir.index'), 'label' => 'Kasir'],
        ];
    }
}
