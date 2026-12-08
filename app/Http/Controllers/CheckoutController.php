<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Sale;
use App\Support\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Checkout pelanggan (tanpa login). Hasilnya adalah PESANAN yang muncul di dashboard kasir;
 * pembayaran & pengurangan stok terjadi saat kasir memprosesnya.
 */
class CheckoutController extends Controller
{
    public function create()
    {
        $lines = Cart::lines();

        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang kamu masih kosong.');
        }

        return view('checkout.create', [
            'lines' => $lines,
            'total' => (int) $lines->sum('subtotal'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name'  => ['required', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'note'           => ['nullable', 'string', 'max:200'],
        ], [
            'customer_name.required' => 'Nama wajib diisi supaya kasir bisa memanggilmu.',
            'customer_phone.regex'   => 'Nomor HP hanya boleh berisi angka, spasi, "+" dan "-" (minimal 6 digit).',
            'note.max'               => 'Catatan maksimal 200 karakter.',
        ]);

        $lines = Cart::lines();

        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang kamu masih kosong.');
        }

        // Stok dihitung dalam pcs (1 pack = isi pcs). Pcs & pack produk yang sama dijumlahkan dulu.
        $needed = [];
        foreach ($lines as $line) {
            $product = $line['product'];
            $needed[$product->id] = ($needed[$product->id] ?? 0) + $line['quantity'] * $product->pcsPer($line['unit']);
        }

        foreach ($lines as $line) {
            $product = $line['product'];

            if ($product->stock < $needed[$product->id]) {
                return redirect()->route('cart.index')->with(
                    'error',
                    'Stok '.$product->name.' tinggal '.$product->stock.' pcs. Kurangi jumlahnya lalu coba lagi.'
                );
            }
        }

        $order = DB::transaction(function () use ($data, $lines) {
            $order = Order::create([
                'order_number'   => 'ORD-'.now(Sale::TIMEZONE)->format('Ymd').'-'.Str::upper(Str::random(5)),
                'token'          => Str::random(32),
                'customer_name'  => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'note'           => $data['note'] ?? null,
                'total'          => (int) $lines->sum('subtotal'),
                'status'         => 'pending',
            ]);

            $order->items()->createMany($lines->map(fn (array $line) => [
                'product_id'   => $line['product']->id,
                'product_name' => $line['product']->name,
                'unit'         => $line['unit'],
                'pcs_per_unit' => $line['product']->pcsPer($line['unit']),
                'price'        => $line['unit_price'],
                'quantity'     => $line['quantity'],
                'subtotal'     => $line['subtotal'],
            ])->all());

            return $order;
        });

        Cart::clear();

        return redirect()->route('checkout.show', $order->token);
    }

    /** Halaman konfirmasi & status pesanan (diakses lewat tautan berisi token, tanpa login). */
    public function show(string $token)
    {
        return view('checkout.show', [
            'order' => Order::with('items')->where('token', $token)->firstOrFail(),
        ]);
    }
}
