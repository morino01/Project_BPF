<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        return view('cart.index', [
            'lines' => Cart::lines(),
            'total' => Cart::total(),
        ]);
    }

    public function store(Request $request, Product $product)
    {
        $quantity = max(1, min(99, (int) $request->input('quantity', 1)));
        $unit = $this->unit($request);
        $label = $product->name.($unit === 'pack' ? ' (pack)' : '');

        if (! $product->supportsUnit($unit)) {
            return back()->with('error', $product->name.' tidak dijual per '.$unit.'.');
        }

        // stok dihitung dalam pcs: 1 pack butuh pack_size pcs
        if ($product->stock < $product->pcsPer($unit)) {
            return back()->with('error', $label.' sedang habis.');
        }

        $before = Cart::raw()[Cart::key($product->id, $unit)] ?? 0;
        $now = Cart::add($product, $quantity, $unit);

        if ($now < $before + $quantity) {
            return back()->with('error', 'Stok '.$product->name.' hanya '.$product->stock.' pcs. Jumlah di keranjang disesuaikan.');
        }

        return back()->with('success', $label.' ditambahkan ke keranjang.');
    }

    public function update(Request $request)
    {
        // kunci input = "id_produk:satuan", mis. quantity[12:pack]
        $quantities = (array) $request->input('quantity', []);

        $ids = collect(array_keys($quantities))->map(fn ($key) => (int) explode(':', (string) $key)[0])->unique()->all();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');

        foreach ($quantities as $key => $quantity) {
            [$id, $unit] = array_pad(explode(':', (string) $key, 2), 2, 'pcs');
            $product = $products->get((int) $id);

            if ($product && is_numeric($quantity)) {
                Cart::set($product, (int) $quantity, $unit);
            }
        }

        return redirect()->route('cart.index')->with('success', 'Keranjang diperbarui.');
    }

    public function destroy(Request $request, Product $product)
    {
        $unit = $this->unit($request);

        Cart::remove($product, $unit);

        return redirect()->route('cart.index')->with('success', $product->name.($unit === 'pack' ? ' (pack)' : '').' dihapus dari keranjang.');
    }

    /** Satuan dari form (atau ?unit=pack di URL); selain "pack" dianggap pcs. */
    private function unit(Request $request): string
    {
        return $request->input('unit') === 'pack' ? 'pack' : 'pcs';
    }
}
