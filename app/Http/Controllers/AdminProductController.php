<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin: tambah, ubah, (non)aktifkan, dan hapus produk.
 * Menghapus aman untuk riwayat: struk & pesanan lama menyimpan nama/harga sendiri (product_id jadi kosong).
 * Yang ikut terhapus: riwayat stok produk itu. Kalau cuma ingin menyembunyikan, pakai Nonaktifkan.
 */
class AdminProductController extends Controller
{
    private const UPLOAD_DIR = 'img/product/uploads';

    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:50']]);

        return view('admin.products', [
            'products' => Product::withoutGlobalScope('active')
                ->with('categories')
                ->when($filters['q'] ?? null, fn ($q, $search) => $q->where(fn ($w) => $w
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('shelf_location', 'like', '%'.$search.'%')
                    ->orWhere('storage_location', 'like', '%'.$search.'%')))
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
                'min_stock'        => (int) $data['min_stock'],
                'shelf_location'   => $this->cleanLocation($data['shelf_location'] ?? null),
                'storage_location' => $this->cleanLocation($data['storage_location'] ?? null),
                'expiry_date'      => $data['expiry_date'] ?? null,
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
            'min_stock'        => (int) $data['min_stock'],
            'shelf_location'   => $this->cleanLocation($data['shelf_location'] ?? null),
            'storage_location' => $this->cleanLocation($data['storage_location'] ?? null),
            'expiry_date'      => $data['expiry_date'] ?? null,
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

    /** Hapus produk permanen (tidak bisa dibatalkan). Ditolak kalau masih ada pesanan online yang menunggu. */
    public function destroy(int $id)
    {
        $product = $this->find($id);

        $pending = OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'pending'))
            ->exists();

        if ($pending) {
            return back()->withErrors(['delete' => 'Produk '.$product->name.' tidak bisa dihapus karena masih ada pesanan online yang menunggu. Proses atau batalkan pesanannya dulu.']);
        }

        $name = $product->name;
        $image = $product->image;

        DB::transaction(function () use ($product) {
            $product->categories()->detach();
            $product->delete();   // riwayat stok ikut terhapus; item penjualan/pesanan lama tetap ada tanpa tautan produk
        });

        $this->deleteImage($image);   // hanya file hasil upload; gambar bawaan tidak disentuh

        return redirect()->route('admin.products')->with('success', 'Produk '.$name.' berhasil dihapus.');
    }

    /* ------------------------------------------------------------------ */

    /** Rapikan isian lokasi: spasi berlebih dibuang, kosong jadi null. */
    private function cleanLocation(?string $value): ?string
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        return $value === '' ? null : $value;
    }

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
            'min_stock'        => ['required', 'integer', 'min:0', 'max:100000'],
            'description'      => ['nullable', 'string', 'max:2000'],
            'shelf_location'   => ['nullable', 'string', 'max:60'],
            'storage_location' => ['nullable', 'string', 'max:60'],
            'expiry_date'      => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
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
            'min_stock.required'     => 'Batas stok minimum wajib diisi (isi 0 kalau tidak perlu peringatan).',
            'min_stock.integer'      => 'Batas stok minimum harus berupa angka bulat.',
            'min_stock.min'          => 'Batas stok minimum tidak boleh negatif.',
            'min_stock.max'          => 'Batas stok minimum terlalu besar.',
            'stock.required'         => 'Stok awal wajib diisi (isi 0 kalau belum ada).',
            'stock.integer'          => 'Stok harus berupa angka bulat.',
            'stock.min'              => 'Stok tidak boleh negatif.',
            'pack_price.integer'       => 'Harga pack harus berupa angka bulat (Rupiah).',
            'pack_price.min'           => 'Harga pack minimal Rp100.',
            'pack_price.required_with' => 'Isi harga per pack, atau kosongkan juga isi per pack.',
            'pack_size.integer'        => 'Isi per pack harus berupa angka bulat.',
            'pack_size.min'            => 'Isi per pack minimal 2 pcs.',
            'pack_size.required_with'  => 'Isi jumlah pcs per pack, atau kosongkan juga harga pack.',
            'expiry_date.date_format' => 'Tanggal kedaluwarsa tidak valid.',
            'expiry_date.after'       => 'Tanggal kedaluwarsa tidak valid.',
            'expiry_date.before'      => 'Tanggal kedaluwarsa tidak valid.',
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
