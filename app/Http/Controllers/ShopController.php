<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    // Harga akhir (setelah diskon) dihitung di SQL supaya filter & sort akurat
    private const FINAL_PRICE_SQL = '(price * (100 - discount_percent) / 100)';

    public function index(Request $request)
    {
        $currentCategory = $request->filled('category')
            ? Category::where('slug', $request->query('category'))->first()
            : null;

        $priceMin = 0;
        $priceMax = max(10000, (int) (ceil(Product::max('price') / 10000) * 10000));

        $minPrice = max($priceMin, (int) $request->query('min_price', $priceMin));
        $maxPrice = min($priceMax, (int) $request->query('max_price', $priceMax));

        $sort = $request->query('sort', 'latest');

        $query = Product::query()->with('categories');

        if ($currentCategory) {
            $query->whereHas('categories', fn ($q) => $q->whereKey($currentCategory->id));
        }

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->query('q').'%');
        }

        if ($request->has('min_price') || $request->has('max_price')) {
            $query->whereRaw(self::FINAL_PRICE_SQL.' between ? and ?', [$minPrice, $maxPrice]);
        }

        match ($sort) {
            'price_asc'  => $query->orderByRaw(self::FINAL_PRICE_SQL.' asc'),
            'price_desc' => $query->orderByRaw(self::FINAL_PRICE_SQL.' desc'),
            'name'       => $query->orderBy('name'),
            default      => $query->latest(),
        };

        return view('shop.index', [
            'products'        => $query->paginate(9)->withQueryString(),
            'categories'      => Category::orderBy('name')->get(),
            'currentCategory' => $currentCategory,
            'saleProducts'    => Product::with('categories')->onSale()->orderByDesc('discount_percent')->take(6)->get(),
            'latestProducts'  => Product::latest()->take(6)->get(),
            'priceMin'        => $priceMin,
            'priceMax'        => $priceMax,
            'minPrice'        => $minPrice,
            'maxPrice'        => $maxPrice,
            'sort'            => $sort,
            'sortOptions'     => [
                'latest'     => 'Newest',
                'price_asc'  => 'Price: low to high',
                'price_desc' => 'Price: high to low',
                'name'       => 'Name: A-Z',
            ],
            // parameter yang harus ikut terbawa saat form sort / price disubmit
            'persist' => collect($request->only(['category', 'q', 'min_price', 'max_price', 'sort']))
                ->filter(fn ($v) => filled($v)),
        ]);
    }

    public function show(Product $product)
    {
        $product->load('categories');

        $related = Product::with('categories')
            ->whereKeyNot($product->id)
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $product->categories->pluck('id')))
            ->take(4)
            ->get();

        return view('shop.show', compact('product', 'related'));
    }
}
