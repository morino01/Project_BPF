@php
    $editing = $product->exists;
    $selected = array_map('intval', (array) old('categories', $editing ? $product->categories->pluck('id')->all() : []));
@endphp

@extends('layouts.admin')

@section('title', ($editing ? 'Edit Produk' : 'Tambah Produk').' | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => $editing ? 'Edit Produk' : 'Tambah Produk',
        'parent'  => ['url' => route('admin.products'), 'label' => 'Produk'],
        'current' => $editing ? $product->name : 'Tambah',
    ])

    <section class="admin" style="padding-top:50px">
        <div class="container">

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" enctype="multipart/form-data" novalidate
                  action="{{ $editing ? route('admin.products.update', $product->id) : route('admin.products.store') }}">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif

                <div class="row">

                    {{-- ================= KIRI: DATA PRODUK ================= --}}
                    <div class="col-lg-8">
                        <div class="checkout__form">
                            <h4>Data Produk</h4>

                            <div class="checkout__input">
                                <p>Nama produk<span>*</span></p>
                                <input type="text" name="name" value="{{ old('name', $product->name) }}" style="color:#1c1c1c"
                                       maxlength="150" required placeholder="Contoh: Pulpen Standard AE7">
                            </div>

                            <div class="row">
                                <div class="col-lg-4 col-md-6">
                                    <div class="checkout__input">
                                        <p>Harga per pcs (Rp)<span>*</span></p>
                                        <input type="number" name="price" value="{{ old('price', $product->price) }}" style="color:#1c1c1c"
                                               min="100" step="1" required placeholder="3000">
                                    </div>
                                </div>
                                <div class="col-lg-4 col-md-6">
                                    <div class="checkout__input">
                                        <p>Diskon (%)</p>
                                        <input type="number" name="discount_percent" value="{{ old('discount_percent', $product->discount_percent ?? 0) }}" style="color:#1c1c1c"
                                               min="0" max="90" step="1" placeholder="0">
                                    </div>
                                </div>
                            </div>

                            <div class="admin-form-box" style="padding-bottom:6px">
                                <h6>Dijual per pack? (opsional)</h6>
                                <div class="row">
                                    <div class="col-lg-6 col-md-6">
                                        <div class="checkout__input">
                                            <p>Harga per pack (Rp)</p>
                                            <input type="number" name="pack_price" value="{{ old('pack_price', $product->pack_price) }}" style="color:#1c1c1c"
                                                   min="100" step="1" placeholder="Contoh: 33000">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6">
                                        <div class="checkout__input">
                                            <p>Isi per pack (pcs)</p>
                                            <input type="number" name="pack_size" value="{{ old('pack_size', $product->pack_size) }}" style="color:#1c1c1c"
                                                   min="2" step="1" placeholder="Contoh: 12">
                                        </div>
                                    </div>
                                </div>
                                <span class="admin-hint" style="margin-bottom:14px">Kosongkan keduanya kalau produk hanya dijual per pcs. Stok selalu dihitung dalam pcs; 1 pack terjual = stok berkurang sebanyak isinya. Diskon (%) berlaku untuk harga pcs dan pack.</span>
                            </div>

                            <div class="checkout__input">
                                @if ($editing)
                                    <p>Stok saat ini (pcs)</p>
                                    <input type="text" value="{{ (int) $product->stock }}" style="color:#6f6f6f;background:#f5f5f5" readonly>
                                    <span class="admin-hint">Stok diubah lewat halaman <a href="{{ route('stock.index', ['q' => $product->name]) }}">Stok</a> supaya tercatat di riwayat.</span>
                                @else
                                    <p>Stok awal (pcs)<span>*</span></p>
                                    <input type="number" name="stock" value="{{ old('stock', 0) }}" style="color:#1c1c1c"
                                           min="0" step="1" required placeholder="0">
                                @endif
                            </div>

                            <div class="checkout__input">
                                <p>Deskripsi</p>
                                <textarea name="description" maxlength="2000" class="form-control" style="min-height:120px;color:#1c1c1c"
                                          placeholder="Deskripsi singkat produk (opsional)">{{ old('description', $product->description) }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- ================= KANAN: GAMBAR, KATEGORI, STATUS ================= --}}
                    <div class="col-lg-4">
                        <div class="admin-form-box">
                            <h6>Gambar</h6>
                            @if ($editing && $product->image)
                                <img src="{{ $product->image_url }}" alt="" class="admin-preview">
                            @endif
                            <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
                            <span class="admin-hint">JPG, PNG, atau WEBP, maksimal 2 MB.{{ $editing ? ' Kosongkan kalau tidak ingin mengganti.' : '' }}</span>
                            <div style="height:14px"></div>
                        </div>

                        <div class="admin-form-box">
                            <h6>Lokasi barang</h6>
                            <div class="checkout__input">
                                <p>Rak display</p>
                                <input type="text" name="shelf_location" value="{{ old('shelf_location', $product->shelf_location) }}" style="color:#1c1c1c"
                                       maxlength="60" placeholder="Contoh: Rak A1">
                            </div>
                            <div class="checkout__input">
                                <p>Area stok / gudang</p>
                                <input type="text" name="storage_location" value="{{ old('storage_location', $product->storage_location) }}" style="color:#1c1c1c"
                                       maxlength="60" placeholder="Contoh: Gudang belakang, dus 3">
                            </div>
                            <div class="checkout__input">
                                <p>Batas stok minimum (pcs)<span>*</span></p>
                                <input type="number" name="min_stock" value="{{ old('min_stock', $product->min_stock ?? \App\Models\Product::DEFAULT_MIN_STOCK) }}" style="color:#1c1c1c"
                                       min="0" max="100000" step="1" required>
                                <span class="admin-hint">Kalau stok sudah segini atau kurang, produk muncul sebagai &ldquo;perlu restock&rdquo;. Barang yang cepat habis sebaiknya diberi batas lebih tinggi.</span>
                            </div>
                            <div class="checkout__input">
                                <p>Tanggal kedaluwarsa</p>
                                <input type="date" name="expiry_date" value="{{ old('expiry_date', $product->expiry_date?->format('Y-m-d')) }}" style="color:#1c1c1c">
                                <span class="admin-hint">Kosongkan untuk barang yang tidak kedaluwarsa. Satu tanggal per produk (terdekat); muncul di daftar &ldquo;segera expired&rdquo; di halaman Stok.</span>
                            </div>
                            <span class="admin-hint" style="margin-bottom:14px">Dilihat admin &amp; kasir. Opsional.@if (config('shop.show_shelf_to_customers')) Rak display juga tampil ke pelanggan.@else Pelanggan tidak melihat lokasi ini.@endif</span>
                        </div>

                        <div class="admin-form-box">
                            <h6>Kategori</h6>
                            @forelse ($categories as $category)
                                <div class="checkout__input__checkbox">
                                    <label for="cat-{{ $category->id }}">
                                        {{ $category->name }}
                                        <input type="checkbox" id="cat-{{ $category->id }}" name="categories[]" value="{{ $category->id }}" @checked(in_array((int) $category->id, $selected, true))>
                                        <span class="checkmark"></span>
                                    </label>
                                </div>
                            @empty
                                <p class="admin-hint">Belum ada kategori.</p>
                            @endforelse
                        </div>

                        <div class="admin-form-box">
                            <h6>Tampilan di toko</h6>

                            <input type="hidden" name="is_active" value="0">
                            <div class="checkout__input__checkbox">
                                <label for="is_active">
                                    Aktif (tampil di toko &amp; kasir)
                                    <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $editing ? $product->is_active : true))>
                                    <span class="checkmark"></span>
                                </label>
                            </div>

                            <input type="hidden" name="is_featured" value="0">
                            <div class="checkout__input__checkbox">
                                <label for="is_featured">
                                    Tampilkan di &ldquo;Featured&rdquo; beranda
                                    <input type="checkbox" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $editing ? $product->is_featured : false))>
                                    <span class="checkmark"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top:10px;margin-bottom:20px">
                    <button type="submit" class="site-btn">{{ $editing ? 'SIMPAN PERUBAHAN' : 'TAMBAH PRODUK' }}</button>
                    <a href="{{ route('admin.products') }}" class="primary-btn cart-btn" style="margin-left:10px">BATAL</a>
                </div>
            </form>
        </div>
    </section>
@endsection
