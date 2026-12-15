<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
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
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'      => ['nullable', 'string', 'max:150'],
            'filter' => ['nullable', Rule::in(['restock', 'expiring', 'slow'])],
        ]);

        $products = Product::query()
            ->select('products.*')
            ->withLastSold()
            ->with('categories')
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('shelf_location', 'like', '%'.$search.'%')
                ->orWhere('storage_location', 'like', '%'.$search.'%')))
            // perlu restock: stok sudah di batas minimum PRODUK itu (atau habis)
            ->when(($filters['filter'] ?? null) === 'restock', fn ($q) => $q->needsRestock())
            // segera expired: masih ada stok dan sudah lewat / kedaluwarsa dalam batas hari
            ->when(($filters['filter'] ?? null) === 'expiring', fn ($q) => $q
                ->expiredOrSoon()
                ->orderBy('expiry_date'))   // yang paling dekat / sudah lewat di atas
            // slow-moving: stok ada tapi tidak terjual dalam SLOW_MOVING_DAYS hari; stok terbanyak (modal tertahan) di atas
            ->when(($filters['filter'] ?? null) === 'slow', fn ($q) => $q
                ->slowMoving()
                ->orderByDesc('stock'))
            ->orderBy('stock')   // stok paling sedikit di atas
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('stock.index', $this->context($request) + [
            'products' => $products,
            'filters'  => $filters,
            'total'    => Product::count(),
            'outCount' => Product::outOfStock()->count(),
            'lowCount' => Product::lowStock()->count(),
            'expiredCount' => Product::expired()->count(),
            'soonCount'    => Product::expiringSoon()->count(),
            'slowCount'    => Product::slowMoving()->count(),
            'expiryDays'   => Product::EXPIRY_WARN_DAYS,
            'slowDays'     => Product::SLOW_MOVING_DAYS,
            'slowCutoff'   => now()->subDays(Product::SLOW_MOVING_DAYS),
        ]);
    }

    /** Tambah / kurangi stok satu produk, lalu catat di riwayat. */
    public function adjust(Request $request, int $id)
    {
        $data = $request->validate([
            'type'     => ['required', Rule::in(['in', 'out'])],
            'unit'     => ['nullable', Rule::in(['pcs', 'pack'])],   // jumlah dihitung dalam pcs atau pack (dikonversi ke pcs)
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            // mengurangi stok WAJIB memilih alasan (rusak / kedaluwarsa / hilang / salah input) supaya kerugian bisa dihitung
            'reason'   => [Rule::requiredIf($request->input('type') === 'out'), 'nullable', Rule::in(array_keys(StockMovement::REASONS))],
            'note'     => ['nullable', 'string', 'max:150'],
        ], [
            'type.required'     => 'Pilih tambah atau kurangi stok.',
            'type.in'           => 'Jenis perubahan stok tidak valid.',
            'unit.in'           => 'Satuan tidak valid.',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.integer'  => 'Jumlah harus berupa angka bulat.',
            'quantity.min'      => 'Jumlah minimal 1.',
            'quantity.max'      => 'Jumlah terlalu besar.',
            'reason.required'   => 'Pilih alasan pengurangan stok (rusak, kedaluwarsa, hilang, atau salah input).',
            'reason.in'         => 'Alasan pengurangan stok tidak valid.',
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
                'reason'       => $data['type'] === 'out' ? $data['reason'] : null,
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
        // pcs barang terbuang per alasan dalam 30 hari terakhir
        $wasted = StockMovement::where('type', 'out')
            ->whereNotNull('reason')
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('reason, COUNT(*) as events, SUM(quantity) as pcs')
            ->groupBy('reason')
            ->get()
            ->keyBy('reason');

        return view('stock.history', $this->context($request) + [
            'movements' => StockMovement::with(['product', 'user'])->latest()->paginate(20),
            'wasted'    => $wasted,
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
