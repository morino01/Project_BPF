@extends($layout)

@section('title', 'Stok Barang | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Stok Barang',
        'parent'  => $parent,
        'current' => 'Stok',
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

            {{-- ================= RINGKASAN ================= --}}
            <div class="row">
                <div class="col-lg-4 col-md-4">
                    <div class="kasir-stat">
                        <span>Produk aktif</span>
                        <strong>{{ number_format($total, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="kasir-stat">
                        <span>Stok menipis (di batas minimum)</span>
                        <strong style="color:#f0a30a">{{ $lowCount }}</strong>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="kasir-stat">
                        <span>Stok habis</span>
                        <strong style="color:#dd2222">{{ $outCount }}</strong>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="kasir-stat">
                        <span>Segera expired (&le; {{ $expiryDays }} hari)</span>
                        <strong style="color:#f0a30a">{{ $soonCount }}</strong>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="kasir-stat">
                        <span>Sudah expired (masih ada stok)</span>
                        <strong style="color:#dd2222">{{ $expiredCount }}</strong>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="kasir-stat">
                        <span>Tidak laku {{ $slowDays }} hari (masih ada stok)</span>
                        <strong style="color:#f0a30a">{{ $slowCount }}</strong>
                    </div>
                </div>
            </div>

            {{-- ================= CARI & FILTER ================= --}}
            <div class="admin__title">
                Daftar stok
                <a href="{{ route('stock.history') }}">Riwayat perubahan stok &rarr;</a>
            </div>

            <form method="GET" action="{{ route('stock.index') }}" class="stock-search">
                @if (! empty($filters['filter']))
                    <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
                @endif
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama produk atau lokasi rak..." autocomplete="off">
                <button type="submit" class="site-btn">CARI</button>
            </form>

            <div class="stock-filter">
                <a href="{{ route('stock.index', array_filter(['q' => $filters['q'] ?? null])) }}"
                   @class(['active' => empty($filters['filter'])])>Semua</a>
                <a href="{{ route('stock.index', array_filter(['q' => $filters['q'] ?? null, 'filter' => 'restock'])) }}"
                   @class(['active' => ($filters['filter'] ?? null) === 'restock'])>Perlu restock</a>
                <a href="{{ route('stock.index', array_filter(['q' => $filters['q'] ?? null, 'filter' => 'expiring'])) }}"
                   @class(['active' => ($filters['filter'] ?? null) === 'expiring'])>Segera expired (&le; {{ $expiryDays }} hari)</a>
                <a href="{{ route('stock.index', array_filter(['q' => $filters['q'] ?? null, 'filter' => 'slow'])) }}"
                   @class(['active' => ($filters['filter'] ?? null) === 'slow'])>Tidak laku {{ $slowDays }} hari</a>
            </div>

            {{-- ================= TABEL ================= --}}
            @if ($products->isEmpty())
                <div class="text-center py-5">
                    <h4>Tidak ada produk yang cocok.</h4>
                </div>
            @else
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align:left">Produk</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                @php($stock = (int) $product->stock)
                                <tr>
                                    <td style="text-align:left">
                                        {{ $product->name }}
                                        <small class="d-block" style="color:#6f6f6f">{{ $product->categories->pluck('name')->join(', ') ?: '-' }}</small>
                                        <small class="d-block" style="color:#1c1c1c"><i class="fa fa-map-marker"></i> Rak: <b>{{ $product->shelf_location ?: '-' }}</b>@if ($product->storage_location) &middot; Stok: <b>{{ $product->storage_location }}</b>@endif</small>
                                    </td>
                                    <td class="total">
                                        {{ number_format($stock, 0, ',', '.') }} pcs
                                        @if ($product->has_pack)
                                            <small class="d-block" style="font-weight:400;color:#6f6f6f">= {{ intdiv($stock, (int) $product->pack_size) }} pack + {{ $stock % (int) $product->pack_size }} pcs</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($stock === 0)
                                            <span class="stock-badge out">Habis</span>
                                        @elseif ($product->is_low_stock)
                                            <span class="stock-badge low">Menipis</span>
                                        @else
                                            <span class="stock-badge">Aman</span>
                                        @endif
                                        <small class="d-block" style="margin-top:4px;color:#6f6f6f">Batas minimum: {{ number_format((int) $product->min_stock, 0, ',', '.') }} pcs</small>
                                        @php($slow = $stock > 0 && $product->created_at && $product->created_at->lte($slowCutoff) && ($product->last_sold_at === null || $product->last_sold_at->lt($slowCutoff)))
                                        @if ($slow)
                                            <small class="d-block" style="margin-top:4px;color:#f0a30a">
                                                Tidak laku {{ $slowDays }} hari &middot;
                                                @if ($product->last_sold_at)
                                                    terakhir terjual {{ $product->last_sold_at->copy()->timezone(\App\Models\Sale::TIMEZONE)->format('d/m/Y') }}
                                                @else
                                                    belum pernah terjual
                                                @endif
                                            </small>
                                        @endif
                                        @if ($product->expiry_date)
                                            @php($days = $product->days_to_expiry)
                                            <small class="d-block" style="margin-top:4px;color:{{ $stock > 0 && $product->expiry_status === 'expired' ? '#dd2222' : ($stock > 0 && $product->expiry_status === 'soon' ? '#f0a30a' : '#6f6f6f') }}">
                                                Exp {{ $product->expiry_date->format('d/m/Y') }}
                                                @if ($stock > 0 && $days < 0)
                                                    (lewat {{ abs($days) }} hari)
                                                @elseif ($stock > 0 && $days <= $expiryDays)
                                                    ({{ $days === 0 ? 'hari ini' : $days.' hari lagi' }})
                                                @endif
                                            </small>
                                        @endif
                                    </td>
                                    <td style="text-align:right">
                                        <button type="button" class="stock-btn"
                                                data-toggle="modal" data-target="#adjust-modal"
                                                data-id="{{ $product->id }}"
                                                data-name="{{ $product->name }}"
                                                data-stock="{{ $stock }}"
                                                data-pack-size="{{ $product->has_pack ? (int) $product->pack_size : 0 }}">Ubah stok</button>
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

    {{-- ================= POPUP UBAH STOK ================= --}}
    <div class="modal fade" id="adjust-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form method="POST" id="adjust-form" action="#" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Ubah stok</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p><strong id="adjust-name"></strong><br>Stok sekarang: <strong id="adjust-stock"></strong></p>

                    <div class="kasir-methods">
                        <label>
                            <input type="radio" name="type" value="in" checked>
                            <span>Tambah (barang masuk)</span>
                        </label>
                        <label>
                            <input type="radio" name="type" value="out">
                            <span>Kurangi (koreksi)</span>
                        </label>
                    </div>

                    <div class="kasir-methods" id="unit-box" style="display:none">
                        <label>
                            <input type="radio" name="unit" value="pcs" checked>
                            <span>Pcs</span>
                        </label>
                        <label>
                            <input type="radio" name="unit" value="pack">
                            <span>Pack</span>
                        </label>
                    </div>

                    <div class="checkout__input">
                        <p>Jumlah<span>*</span></p>
                        <input type="number" name="quantity" min="1" max="100000" step="1" required placeholder="0">
                        <span class="admin-hint" id="unit-preview"></span>
                    </div>

                    <div class="checkout__input" id="reason-box" style="display:none">
                        <p>Alasan pengurangan<span>*</span></p>
                        <select name="reason" style="width:100%;height:46px;border:1px solid #ebebeb;padding:0 15px;color:#1c1c1c;background:#fff">
                            <option value="">Pilih alasan...</option>
                            @foreach (\App\Models\StockMovement::REASONS as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="checkout__input" style="margin-bottom:0">
                        <p>Catatan (opsional)</p>
                        <input type="text" name="note" maxlength="150" autocomplete="off" placeholder="Contoh: kiriman supplier">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="stock-btn gray" data-dismiss="modal" style="padding:12px 22px">BATAL</button>
                    <button type="submit" class="site-btn">SIMPAN</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            'use strict';

            var base = @json(url('/stok'));
            var packSize = 0;   // isi pcs per pack produk yang sedang diubah (0 = tidak punya pack)

            // Kalau produk punya pack: tampilkan pilihan Pcs/Pack dan hasil konversinya ke pcs
            function syncUnit() {
                $('#unit-box').toggle(packSize > 0);

                var unit = $('input[name="unit"]:checked').val() || 'pcs';
                var qty = parseInt($('#adjust-form input[name="quantity"]').val(), 10) || 0;
                var text = '';

                if (packSize > 0) {
                    text = '1 pack = ' + packSize + ' pcs';
                    if (unit === 'pack' && qty > 0) { text += ' \u2192 ' + (qty * packSize) + ' pcs'; }
                }

                $('#unit-preview').text(text);
            }

            // Mengurangi stok wajib memilih alasan
            function syncType() {
                var out = $('input[name="type"]:checked').val() === 'out';
                $('#reason-box').toggle(out);
                $('#adjust-form select[name="reason"]').prop('required', out);
                if (!out) { $('#adjust-form select[name="reason"]').val(''); }
                $('#adjust-form input[name="note"]').attr('placeholder', out ? 'Opsional, mis. dus basah kena bocor' : 'Contoh: kiriman supplier');
            }

            $('#adjust-modal').on('show.bs.modal', function (e) {
                var $btn = $(e.relatedTarget);
                $('#adjust-form')[0].reset();
                $('#adjust-form').attr('action', base + '/' + $btn.data('id'));
                $('#adjust-name').text($btn.data('name'));
                $('#adjust-stock').text($btn.data('stock') + ' pcs');
                packSize = parseInt($btn.attr('data-pack-size'), 10) || 0;
                syncType();
                syncUnit();
            });

            $('#adjust-modal').on('shown.bs.modal', function () {
                $('#adjust-form input[name="quantity"]').trigger('focus');
            });

            $('input[name="type"]').on('change', syncType);
            $('input[name="unit"]').on('change', syncUnit);
            $('#adjust-form input[name="quantity"]').on('input', syncUnit);
        });
    </script>
@endpush
