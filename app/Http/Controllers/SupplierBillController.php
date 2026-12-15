<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Shift;
use App\Models\SupplierBill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Admin: tagihan supplier & jatuh tempo. Menandai lunas otomatis mencatat pengeluaran. */
class SupplierBillController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['unpaid', 'paid', 'all'])],
        ]);
        $status = $filters['status'] ?? 'unpaid';

        $bills = SupplierBill::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderBy($status === 'paid' ? 'paid_at' : 'due_date', $status === 'paid' ? 'desc' : 'asc')
            ->paginate(15)
            ->withQueryString();

        $unpaid = SupplierBill::where('status', 'unpaid');

        return view('admin.bills', [
            'bills'       => $bills,
            'status'      => $status,
            'unpaidCount' => (clone $unpaid)->count(),
            'unpaidTotal' => (int) (clone $unpaid)->sum('amount'),
            'openShift'   => Shift::current(),
            'sources'     => Expense::SOURCES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_name'  => ['required', 'string', 'max:100'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'amount'         => ['required', 'integer', 'min:1', 'max:1000000000'],
            'due_date'       => ['required', 'date_format:Y-m-d'],
            'note'           => ['nullable', 'string', 'max:200'],
        ], [
            'supplier_name.required' => 'Nama supplier wajib diisi.',
            'amount.required'        => 'Nominal tagihan wajib diisi.',
            'amount.integer'         => 'Nominal harus berupa angka bulat (Rupiah).',
            'due_date.required'      => 'Tanggal jatuh tempo wajib diisi.',
            'due_date.date_format'   => 'Format tanggal jatuh tempo tidak valid.',
        ]);

        SupplierBill::create($data + [
            'status'     => 'unpaid',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Tagihan '.$data['supplier_name'].' dicatat.');
    }

    /** Tandai lunas + catat sebagai pengeluaran (dari kas laci atau rekening). */
    public function pay(Request $request, int $id)
    {
        $data = $request->validate([
            'source' => ['required', Rule::in(array_keys(Expense::SOURCES))],
        ], [
            'source.required' => 'Pilih sumber uang pembayaran.',
        ]);

        DB::transaction(function () use ($data, $request, $id) {
            $bill = SupplierBill::lockForUpdate()->findOrFail($id);

            if ($bill->status === 'paid') {
                throw ValidationException::withMessages(['source' => 'Tagihan ini sudah lunas.']);
            }

            $shift = Shift::current();

            if ($data['source'] === 'cash' && ! $shift) {
                throw ValidationException::withMessages([
                    'source' => 'Pembayaran dari kas laci hanya bisa dicatat saat ada shift yang berjalan. Pilih "Rekening / lainnya" atau minta kasir membuka shift.',
                ]);
            }

            Expense::create([
                'user_id'          => $request->user()->id,
                'shift_id'         => $shift?->id,
                'supplier_bill_id' => $bill->id,
                'category'         => 'supplier',
                'source'           => $data['source'],
                'amount'           => $bill->amount,
                'note'             => 'Bayar tagihan '.$bill->supplier_name.($bill->invoice_number ? ' (faktur '.$bill->invoice_number.')' : ''),
            ]);

            $bill->forceFill([
                'status'  => 'paid',
                'paid_at' => now(),
                'paid_by' => $request->user()->id,
            ])->save();
        });

        return back()->with('success', 'Tagihan ditandai lunas dan dicatat sebagai pengeluaran.');
    }

    /** Hapus tagihan yang salah input (hanya yang belum lunas). */
    public function destroy(int $id)
    {
        $bill = SupplierBill::findOrFail($id);

        if ($bill->status === 'paid') {
            return back()->with('error', 'Tagihan yang sudah lunas tidak bisa dihapus.');
        }

        $bill->delete();

        return back()->with('success', 'Tagihan dihapus.');
    }
}
