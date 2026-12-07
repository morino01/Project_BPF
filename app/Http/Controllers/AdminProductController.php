<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin: tambah, ubah, dan (non)aktifkan produk. Produk tidak dihapus supaya riwayat penjualan tetap utuh. */
class AdminProductController extends Controller
{
    private const UPLOAD_DIR = 'img/product/uploads';

    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:50']]);

        return view('admin.products', [
            'products' => Product::withoutGlobalScope('active')
                ->with('categories')
                ->when($filters['q'] ?? null, fn ($q, $search) => $q->where('name', 'like', '%'.$search.'%'))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'filters'  => $filters,
        ]);
    }

    public function create()
    {
        return view('admin.product-form', [
            'product'    => new Product(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null, true), $this->messages());

        $product = DB::transaction(function () use ($request, $data) {
            $product = new Product();
            $product->fill([
                'name'             => $data['name'],
                'slug'             => $this->uniqueSlug($data['name']),
                'description'      => $data['description'] ?? null,
                'price'            => $data['price'],
                'discount_percent' => (int) ($data['discount_percent'] ?? 0),
                'stock'            => (int) $data['stock'],
                'is_featured'      => $request->boolean('is_featured'),
            ]);
            $product->pack_price = $data['pack_price'] ?? null;
            $product->pack_size = $data['pack_size'] ?? null;
            $product->is_active = $request->boolean('is_active');

            if ($request->hasFile('image')) {
                $product->image = $this->storeImage($request->file('image'));
            }

            $product->save();
            $product->categories()->sync($data['categories'] ?? []);

            if ($product->stock > 0) {
                StockMovement::create([
                    'product_id'   => $product->id,
                    'user_id'      => $request->user()->id,
                    'type'         => 'initial',
                    'quantity'     => $product->stock,
                    'stock_before' => 0,
                    'stock_after'  => $product->stock,
                    'note'         => 'Stok awal produk baru',
                ]);
            }

            return $product;
        });

        return redirect()->route('admin.products')->with('success', 'Produk '.$product->name.' berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('admin.product-form', [
            'product'    => $this->find($id)->load('categories'),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $product = $this->find($id);
        $data = $request->validate($this->rules($product->id, false), $this->messages());

        // slug sengaja tidak diubah supaya tautan produk yang sudah beredar tetap jalan; stok diubah lewat halaman Stok
        $product->fill([
            'name'             => $data['name'],
            'description'      => $data['description'] ?? null,
            'price'            => $data['price'],
            'discount_percent' => (int) ($data['discount_percent'] ?? 0),
            'is_featured'      => $request->boolean('is_featured'),
        ]);
        $product->pack_price = $data['pack_price'] ?? null;
        $product->pack_size = $data['pack_size'] ?? null;
        $product->is_active = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $this->deleteImage($product->image);
            $product->image = $this->storeImage($request->file('image'));
        }

        $product->save();
        $product->categories()->sync($data['categories'] ?? []);

        return redirect()->route('admin.products')->with('success', 'Produk '.$product->name.' berhasil diperbarui.');
    }

    /** Aktifkan / nonaktifkan produk. */
    public function toggle(int $id)
    {
        $product = $this->find($id);
        $product->is_active = ! $product->is_active;
        $product->save();

        return back()->with('success', 'Produk '.$product->name.($product->is_active ? ' diaktifkan kembali.' : ' dinonaktifkan (tidak tampil di toko & kasir).'));
    }

    /* ------------------------------------------------------------------ */

    /** Cari produk termasuk yang nonaktif. */
    private function find(int $id): Product
    {
        return Product::withoutGlobalScope('active')->findOrFail($id);
    }

    private function rules(?int $ignoreId, bool $withStock): array
    {
        $rules = [
            'name'             => ['required', 'string', 'max:150', Rule::unique('products', 'name')->ignore($ignoreId)],
            'price'            => ['required', 'integer', 'min:100', 'max:100000000'],
            'discount_percent' => ['nullable', 'integer', 'min:0', 'max:90'],
            // harga & isi pack harus diisi berpasangan (atau dikosongkan dua-duanya = hanya dijual per pcs)
            'pack_price'       => ['nullable', 'integer', 'min:100', 'max:100000000', 'required_with:pack_size'],
            'pack_size'        => ['nullable', 'integer', 'min:2', 'max:10000', 'required_with:pack_price'],
            'description'      => ['nullable', 'string', 'max:2000'],
            'categories'       => ['nullable', 'array'],
            'categories.*'     => ['integer', 'exists:categories,id'],
            'image'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($withStock) {
            $rules['stock'] = ['required', 'integer', 'min:0', 'max:100000'];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'name.required'          => 'Nama produk wajib diisi.',
            'name.unique'            => 'Sudah ada produk dengan nama ini.',
            'price.required'         => 'Harga per pcs wajib diisi.',
            'price.integer'          => 'Harga per pcs harus berupa angka bulat (Rupiah).',
            'price.min'              => 'Harga minimal Rp100.',
            'price.max'              => 'Harga terlalu besar.',
            'discount_percent.max'   => 'Diskon maksimal 90%.',
            'discount_percent.min'   => 'Diskon tidak boleh negatif.',
            'stock.required'         => 'Stok awal wajib diisi (isi 0 kalau belum ada).',
            'stock.integer'          => 'Stok harus berupa angka bulat.',
            'stock.min'              => 'Stok tidak boleh negatif.',
            'pack_price.integer'       => 'Harga pack harus berupa angka bulat (Rupiah).',
            'pack_price.min'           => 'Harga pack minimal Rp100.',
            'pack_price.required_with' => 'Isi harga per pack, atau kosongkan juga isi per pack.',
            'pack_size.integer'        => 'Isi per pack harus berupa angka bulat.',
            'pack_size.min'            => 'Isi per pack minimal 2 pcs.',
            'pack_size.required_with'  => 'Isi jumlah pcs per pack, atau kosongkan juga harga pack.',
            'categories.*.exists'    => 'Kategori yang dipilih tidak valid.',
            'image.image'            => 'File harus berupa gambar.',
            'image.mimes'            => 'Gambar harus berformat JPG, PNG, atau WEBP.',
            'image.max'              => 'Ukuran gambar maksimal 2 MB.',
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $i = 2;

        while (Product::withoutGlobalScopes()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Simpan gambar ke public/img/product/uploads (path berawalan "img/" dibaca langsung oleh HasImageUrl). */
    private function storeImage(UploadedFile $file): string
    {
        $dir = public_path(self::UPLOAD_DIR);
        File::ensureDirectoryExists($dir);

        $name = Str::uuid()->toString().'.'.$file->extension();
        $file->move($dir, $name);

        return self::UPLOAD_DIR.'/'.$name;
    }

    /** Hanya menghapus gambar hasil upload; gambar bawaan template tidak disentuh. */
    private function deleteImage(?string $path): void
    {
        if ($path && Str::startsWith($path, self::UPLOAD_DIR.'/')) {
            File::delete(public_path($path));
        }
    }
}
