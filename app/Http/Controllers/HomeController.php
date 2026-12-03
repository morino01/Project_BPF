<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            // carousel kategori (hanya kategori yang punya gambar)
            'carouselCategories' => Category::whereNotNull('image')->orderBy('id')->get(),

            // Featured Product + tab filter kategori (MixItUp)
            'featured' => Product::with('categories')->featured()->latest()->take(8)->get(),
            'featuredCategories' => Category::whereHas('products', fn ($q) => $q->where('is_featured', true))
                ->orderBy('name')->get(),

            // 3 slider di bawah banner
            'latest'       => Product::latest()->take(9)->get(),
            'topRated'     => Product::orderByDesc('rating')->take(9)->get(),
            'mostReviewed' => Product::orderByDesc('reviews_count')->take(9)->get(),
        ]);
    }
}
