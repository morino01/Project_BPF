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

        if ($product->stock < 1) {
            return back()->with('error', $product->name.' sedang habis.');
        }

        $before = Cart::raw()[$product->id] ?? 0;
        $now = Cart::add($product, $quantity);

        if ($now < $before + $quantity) {
            return back()->with('error', 'Stok '.$product->name.' hanya '.$product->stock.'. Jumlah di keranjang disesuaikan.');
        }

        return back()->with('success', $product->name.' ditambahkan ke keranjang.');
    }

    public function update(Request $request)
    {
        $quantities = (array) $request->input('quantity', []);
        $products = Product::whereIn('id', array_keys($quantities))->get()->keyBy('id');

        foreach ($quantities as $id => $quantity) {
            $product = $products->get((int) $id);

            if ($product && is_numeric($quantity)) {
                Cart::set($product, (int) $quantity);
            }
        }

        return redirect()->route('cart.index')->with('success', 'Keranjang diperbarui.');
    }

    public function destroy(Product $product)
    {
        Cart::remove($product);

        return redirect()->route('cart.index')->with('success', $product->name.' dihapus dari keranjang.');
    }
}
