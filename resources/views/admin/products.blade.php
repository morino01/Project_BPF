@extends('layouts.admin')

@section('title', 'Kelola Produk | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Kelola Produk',
        'parent'  => ['url' => route('admin.dashboard'), 'label' => 'Dashboard'],
        'current' => 'Produk',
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

            <div class="row">
                <div class="col-lg-8 col-md-8">
                    <form method="GET" action="{{ route('admin.products') }}" class="stock-search">
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama produk atau lokasi rak..." autocomplete="off">
                        <button type="submit" class="site-btn">CARI</button>
                    </form>
                </div>
                <div class="col-lg-4 col-md-4 text-md-right" style="margin-bottom:15px">
                    <a href="{{ route('admin.products.create') }}" class="primary-btn">+ TAMBAH PRODUK</a>
                </div>
            </div>

            @if ($products->isEmpty())
                <div class="text-center py-5">
                    <h4>Tidak ada produk yang cocok.</h4>
                </div>
            @else
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th></th>
                                <th style="text-align:left">Produk</th>
                                <th style="text-align:right">Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th style="text-align:right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr>
                                    <td><img src="{{ $product->image_url }}" alt="" class="admin-thumb"></td>
                                    <td style="text-align:left">
                                        {{ $product->name }}
                                        <small class="d-block" style="color:#6f6f6f">{{ $product->categories->pluck('name')->join(', ') ?: 'Tanpa kategori' }}</small>
                                        <small class="d-block" style="color:#6f6f6f"><i class="fa fa-map-marker"></i> {{ $product->shelf_location ?: '-' }}@if ($product->storage_location) &middot; Stok: {{ $product->storage_location }}@endif</small>
                                    </td>
                                    <td class="total" style="text-align:right">
                                        {{ $product->formatted_price }} <small style="font-weight:400;color:#6f6f6f">/ pcs</small>
                                        @if ($product->has_pack)
                                            <small class="d-block" style="font-weight:400;color:#1c1c1c">{{ $product->formatted_pack_price }} <span style="color:#6f6f6f">/ pack (isi {{ $product->pack_size }})</span></small>
                                        @endif
                                        @if ($product->has_discount)
                                            <small class="d-block" style="color:#dd2222;font-weight:400">diskon {{ $product->discount_percent }}%</small>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('stock.index', ['q' => $product->name]) }}">{{ number_format((int) $product->stock, 0, ',', '.') }} pcs</a>
                                    </td>
                                    <td>
                                        <span @class(['stock-badge', 'off' => ! $product->is_active])>{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </td>
                                    <td style="text-align:right;white-space:nowrap">
                                        <a href="{{ route('admin.products.edit', $product->id) }}" class="admin-linkbtn">Edit</a>
                                        &nbsp;
                                        <form method="POST" action="{{ route('admin.products.toggle', $product->id) }}" style="display:inline"
                                              @if ($product->is_active) onsubmit="return confirm('Nonaktifkan produk ini? Produk tidak akan tampil di toko dan kasir.')" @endif>
                                            @csrf
                                            <button type="submit" @class(['admin-linkbtn', 'danger' => $product->is_active])>{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        &nbsp;
                                        <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" style="display:inline"
                                              onsubmit="return confirm('HAPUS PERMANEN {{ e(addslashes($product->name)) }}?\n\nProduk dan riwayat stoknya akan hilang dan tidak bisa dikembalikan. Struk penjualan lama tetap aman.\n\nKalau hanya ingin menyembunyikan, pilih Nonaktifkan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="admin-linkbtn danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $products->links('vendor.pagination.ogani') }}
            @endif
        </div>
    </section>
@endsection
