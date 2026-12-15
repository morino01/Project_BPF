<?php

namespace App\View\Components;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Bagian "Hero" (daftar departemen + kotak pencarian).
 * Dipakai di home (<x-hero />) dan halaman lain (<x-hero :normal="true" />).
 */
class Hero extends Component
{
    public $categories;

    public function __construct(public bool $normal = false)
    {
        $this->categories = Category::orderBy('name')->get();
    }

    public function render(): View
    {
        return view('components.hero');
    }
}
