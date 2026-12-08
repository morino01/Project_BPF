<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Monitoring & penyesuaian stok. Boleh dipakai admin DAN kasir:
 * tambah stok (barang masuk) dan kurangi stok (koreksi salah input). Setiap perubahan dicatat.
 */
class StockController extends Controller
{
    /** Stok sampai angka ini dianggap "menipis". */
    private const LOW_STOCK = 10;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'      => ['nullable', 'string', 'max:150'],
            'filter' => ['nullable', Rule::in(['restock'])],
        ]);

        $products = Product::query()
            ->with('categories')
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where('name', 'like', '%'.$search.'%'))
            ->when(($filters['filter'] ?? null) === 'restock', fn ($q) => $q->where('stock', '<=', self::LOW_STOCK))
            ->orderBy('stock')   // stok paling sedikit di atas
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $summary = Product::selectRaw(
            'COUNT(*) as total,
             COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) as out_count,
             COALESCE(SUM(CASE WHEN stock > 0 AND stock <= ? THEN 1 ELSE 0 END), 0) as low_count',
            [self::LOW_STOCK]
        )->first();

        return view('stock.index', $this->context($request) + [
            'products' => $products,
            'filters'  => $filters,
            'total'    => (int) $summary->total,
            'outCount' => (int) $summary->out_count,
            'lowCount' => (int) $summary->low_count,
            'lowStock' => self::LOW_STOCK,
        ]);
    }

    /** Tambah / kurangi stok satu produk, lalu catat di riwayat. */
    public function adjust(Request $request, int $id)
    {
        $data = $request->validate([
            'type'     => ['required', Rule::in(['in', 'out'])],
            'unit'     => ['nullable', Rule::in(['pcs', 'pack'])],   // jumlah dihitung dalam pcs atau pack (dikonversi ke pcs)
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            // mengurangi stok WAJIB diberi alasan (mis. "salah input", "rusak") supaya bisa dilacak
            'note'     => [Rule::requiredIf($request->input('type') === 'out'), 'nullable', 'string', 'max:150'],
        ], [
            'type.required'     => 'Pilih tambah atau kurangi stok.',
            'type.in'           => 'Jenis perubahan stok tidak valid.',
            'unit.in'           => 'Satuan tidak valid.',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.integer'  => 'Jumlah harus berupa angka bulat.',
            'quantity.min'      => 'Jumlah minimal 1.',
            'quantity.max'      => 'Jumlah terlalu besar.',
            'note.required'     => 'Isi alasan pengurangan stok (mis. salah input).',
            'note.max'          => 'Catatan maksimal 150 karakter.',
        ]);

        $quantity = (int) $data['quantity'];
        $unit = $data['unit'] ?? 'pcs';

        $result = DB::transaction(function () use ($data, $quantity, $unit, $id, $request) {
            $product = Product::lockForUpdate()->findOrFail($id);

            if (! $product->supportsUnit($unit)) {
                throw ValidationException::withMessages([
                    'unit' => $product->name.' tidak punya satuan pack. Pakai pcs.',
                ]);
            }

            // stok selalu dalam pcs: jumlah pack dikonversi dulu
            $pcs = $quantity * $product->pcsPer($unit);

            $before = (int) $product->stock;
            $after = $data['type'] === 'in' ? $before + $pcs : $before - $pcs;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok '.$product->name.' hanya '.$before.' pcs, tidak bisa dikurangi '.$pcs.' pcs.',
                ]);
            }

            $product->stock = $after;
            $product->save();

            StockMovement::create([
                'product_id'   => $product->id,
                'user_id'      => $request->user()->id,
                'type'         => $data['type'],
                'quantity'     => $pcs,
                'stock_before' => $before,
                'stock_after'  => $after,
                'note'         => $data['note'] ?? null,
            ]);

            return [$product->name, $before, $after, $pcs];
        });

        [$name, $before, $after, $pcs] = $result;
        $sign = $data['type'] === 'in' ? '+' : '-';
        $detail = $unit === 'pack' ? ', '.$quantity.' pack' : '';

        return back()->with('success', 'Stok '.$name.': '.$before.' → '.$after.' pcs ('.$sign.$pcs.' pcs'.$detail.').');
    }

    /** Riwayat perubahan stok. */
    public function history(Request $request)
    {
        return view('stock.history', $this->context($request) + [
            'movements' => StockMovement::with(['product', 'user'])->latest()->paginate(20),
        ]);
    }

    /** Layout & breadcrumb mengikuti role yang sedang membuka halaman. */
    private function context(Request $request): array
    {
        $admin = $request->user()->role === 'admin';

        return [
            'layout' => $admin ? 'layouts.admin' : 'layouts.kasir',
            'parent' => $admin
                ? ['url' => route('admin.dashboard'), 'label' => 'Dashboard']
                : ['url' => route('kasir.index'), 'label' => 'Kasir'],
        ];
    }
}
