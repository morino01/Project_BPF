<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KasirController extends Controller
{
    /** Halaman kasir: daftar produk + keranjang transaksi. Dengan ?order=ID, isi pesanan online terisi otomatis. */
    public function index(Request $request)
    {
        $order = null;
        $prefill = [];

        if ($request->filled('order')) {
            $order = Order::with('items')->where('status', 'pending')->find((int) $request->query('order'));

            if (! $order) {
                return redirect()->route('kasir.orders')->with('error', 'Pesanan tidak ditemukan atau sudah diproses.');
            }

            $prefill = $order->items->map(fn ($item) => [
                'id'   => $item->product_id,
                'unit' => $item->unit,
                'qty'  => (int) $item->quantity,
                'name' => $item->product_name,
            ])->values();
        }

        // Dikirim sebagai JSON; pencarian, filter, dan keranjang berjalan di browser (tanpa reload).
        $products = Product::with('categories')->orderBy('name')->get()->map(fn (Product $p) => [
            'id'             => $p->id,
            'name'           => $p->name,
            'price'          => $p->final_price,   // harga setelah diskon
            'original_price' => (int) $p->price,
            'discount'       => (int) $p->discount_percent,
            'stock'          => (int) $p->stock,                       // dalam pcs
            'pack_price'     => $p->has_pack ? $p->final_pack_price : 0, // harga per pack setelah diskon (0 = tidak dijual per pack)
            'pack_size'      => $p->has_pack ? (int) $p->pack_size : 0,  // isi pcs per pack
            'image'          => $p->image_url,
            'shelf'          => (string) $p->shelf_location,    // lokasi rak display
            'storage'        => (string) $p->storage_location,  // lokasi area stok
            'categories'     => $p->categories->pluck('id')->all(),
        ])->values();

        return view('kasir.index', [
            'products'   => $products,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'methods'    => Sale::METHODS,
            'order'      => $order,
            'prefill'    => $prefill,
            'pendingCount' => Order::where('status', 'pending')->count(),
            'shift'      => Shift::current(),
        ]);
    }

    /**
     * Simpan transaksi. Harga & stok SELALU dihitung ulang dari database, bukan dari browser.
     * Item dikirim per produk dan per satuan: items[id_produk][pcs|pack] = jumlah.
     * Stok dihitung dalam pcs: 1 pack = pack_size pcs.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'items'          => ['required', 'array', 'min:1'],
            'items.*'        => ['required', 'array', 'min:1'],
            'items.*.*'      => ['required', 'integer', 'min:1', 'max:999'],
            'payment_method' => ['required', Rule::in(array_keys(Sale::METHODS))],
            'paid_amount'    => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'order_id'       => ['nullable', 'integer'],
        ], [
            'items.required'          => 'Belum ada barang di transaksi.',
            'items.min'               => 'Belum ada barang di transaksi.',
            'items.*.array'           => 'Data barang tidak valid.',
            'items.*.*.integer'       => 'Jumlah barang tidak valid.',
            'items.*.*.min'           => 'Jumlah barang minimal 1.',
            'items.*.*.max'           => 'Jumlah barang maksimal 999.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in'       => 'Metode pembayaran tidak valid.',
            'paid_amount.integer'     => 'Uang diterima harus berupa angka.',
            'paid_amount.max'         => 'Nominal uang diterima terlalu besar.',
        ]);

        // [product_id => ['pcs' => jumlah, 'pack' => jumlah]]
        $items = [];
        foreach ($data['items'] as $id => $units) {
            foreach ($units as $unit => $qty) {
                if (! in_array($unit, ['pcs', 'pack'], true)) {
                    throw ValidationException::withMessages(['items' => 'Satuan barang tidak valid.']);
                }

                $items[(int) $id][$unit] = (int) $qty;
            }
        }

        $sale = DB::transaction(function () use ($data, $items, $request) {
            // Setiap transaksi harus tertaut ke shift yang berjalan (dasar hitungan kas laci)
            $shift = Shift::current();

            if (! $shift) {
                throw ValidationException::withMessages([
                    'items' => 'Shift kasir belum dibuka. Buka shift dulu di menu Shift, lalu ulangi transaksi.',
                ]);
            }

            // Kalau transaksi ini berasal dari pesanan online: pastikan masih menunggu (belum diproses kasir lain)
            $order = null;
            if (! empty($data['order_id'])) {
                $order = Order::lockForUpdate()->find((int) $data['order_id']);

                if (! $order || $order->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'items' => 'Pesanan online ini sudah diproses atau dibatalkan.',
                    ]);
                }
            }

            $products = Product::whereIn('id', array_keys($items))->lockForUpdate()->get()->keyBy('id');

            // 1) cek produk, satuan & stok (dalam pcs), hitung total
            $lines = [];
            $total = 0;
            $deduct = []; // product_id => total pcs yang keluar dari stok

            foreach ($items as $id => $units) {
                $product = $products->get($id);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Ada produk yang sudah tidak tersedia. Muat ulang halaman kasir.',
                    ]);
                }

                $pcsNeeded = 0;

                foreach ($units as $unit => $qty) {
                    if (! $product->supportsUnit($unit)) {
                        throw ValidationException::withMessages([
                            'items' => $product->name.' tidak dijual per '.$unit.'. Muat ulang halaman kasir.',
                        ]);
                    }

                    $perUnit = $product->pcsPer($unit);
                    $price = $product->unitPrice($unit);
                    $subtotal = $price * $qty;

                    $total += $subtotal;
                    $pcsNeeded += $perUnit * $qty;

                    $lines[] = [
                        'product_id'   => $product->id,
                        'product_name' => $product->name,
                        'unit'         => $unit,
                        'pcs_per_unit' => $perUnit,
                        'price'        => $price,
                        'quantity'     => $qty,
                        'subtotal'     => $subtotal,
                    ];
                }

                if ($product->stock < $pcsNeeded) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok '.$product->name.' tinggal '.$product->stock.' pcs (transaksi ini butuh '.$pcsNeeded.' pcs).',
                    ]);
                }

                $deduct[$id] = $pcsNeeded;
            }

            // 2) cek pembayaran (non-tunai dianggap pas)
            $isCash = $data['payment_method'] === 'cash';
            $paid = $isCash ? (int) ($data['paid_amount'] ?? 0) : $total;

            if ($paid < $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Uang diterima kurang dari total ('.Product::rupiah($total).').',
                ]);
            }

            // 3) simpan transaksi & kurangi stok
            $sale = Sale::create([
                'invoice_number' => 'INV-'.now(Sale::TIMEZONE)->format('Ymd').'-'.Str::upper(Str::random(5)),
                'user_id'        => $request->user()->id,
                'shift_id'       => $shift->id,
                'total'          => $total,
                'payment_method' => $data['payment_method'],
                'paid_amount'    => $paid,
                'change_amount'  => $paid - $total,
            ]);

            $sale->items()->createMany($lines);

            foreach ($deduct as $id => $pcs) {
                $products->get($id)->decrement('stock', $pcs);
            }

            // pesanan online -> selesai, tertaut ke penjualan ini
            if ($order) {
                $order->forceFill([
                    'status'     => 'completed',
                    'sale_id'    => $sale->id,
                    'handled_by' => $request->user()->id,
                    'handled_at' => now(),
                ])->save();
            }

            return $sale;
        });

        return redirect()->route('kasir.receipt', $sale)->with('success', 'Transaksi berhasil disimpan.');
    }

    /** Struk (bisa dicetak). */
    public function show(Sale $sale)
    {
        return view('kasir.receipt', [
            'sale' => $sale->load(['items', 'cashier', 'order']),
        ]);
    }

    /** Riwayat transaksi + ringkasan hari ini. */
    public function history()
    {
        // "Hari ini" menurut zona waktu toko, lalu diubah ke zona database (UTC) untuk query
        $start = now(Sale::TIMEZONE)->startOfDay()->timezone(config('app.timezone'));
        $end = now(Sale::TIMEZONE)->endOfDay()->timezone(config('app.timezone'));

        return view('kasir.history', [
            'sales'      => Sale::with('cashier')->withCount('items')->latest()->paginate(15),
            'todayCount' => Sale::active()->whereBetween('created_at', [$start, $end])->count(),
            'todayTotal' => (int) Sale::active()->whereBetween('created_at', [$start, $end])->sum('total'),
        ]);
    }
}
