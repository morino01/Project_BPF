@extends('layouts.kasir')

@section('title', 'Kasir | '.config('shop.name'))

@section('content')
    <section class="kasir">
        <div class="container">

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if (! $shift)
                <div class="alert alert-danger">
                    <strong>Shift belum dibuka.</strong> Transaksi belum bisa disimpan.
                    <a href="{{ route('kasir.shift') }}" class="alert-link">Buka shift sekarang</a>
                </div>
            @endif

            @if ($order)
                <div class="alert alert-info">
                    <strong>Memproses pesanan {{ $order->order_number }}</strong>
                    a.n. {{ $order->customer_name }}@if ($order->customer_phone) ({{ $order->customer_phone }})@endif.
                    Total saat dipesan: <strong>{{ $order->formatted_total }}</strong>.
                    @if ($order->note) Catatan: &ldquo;{{ $order->note }}&rdquo;. @endif
                    Jumlah barang masih bisa diubah sebelum dibayar.
                    <a href="{{ route('kasir.index') }}" class="alert-link">Lepas pesanan</a> &middot;
                    <a href="{{ route('kasir.orders') }}" class="alert-link">Daftar pesanan</a>
                </div>
            @else
                <div class="alert alert-warning" id="order-alert" style="{{ $pendingCount > 0 ? '' : 'display:none' }}">
                    Ada <b>{{ $pendingCount }}</b> pesanan online menunggu.
                    <a href="{{ route('kasir.orders') }}" class="alert-link">Lihat pesanan</a>
                </div>
            @endif

            <div class="row">

                {{-- ================= DAFTAR PRODUK ================= --}}
                <div class="col-lg-7">
                    <h4 class="kasir__title">Produk</h4>

                    <div class="kasir__search">
                        <input type="text" id="kasir-search" placeholder="Cari nama produk atau lokasi rak..." autocomplete="off" autofocus>
                    </div>

                    <div class="featured__controls">
                        <ul>
                            <li class="active" data-cat="all">Semua</li>
                            @foreach ($categories as $category)
                                <li data-cat="{{ $category->id }}">{{ $category->name }}</li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="row" id="kasir-products"></div>
                    <div class="kasir-empty" id="kasir-empty">Produk tidak ditemukan.</div>
                </div>

                {{-- ================= TRANSAKSI ================= --}}
                <div class="col-lg-5">
                    <div class="shoping__checkout kasir-order">
                        <h5>Transaksi Baru</h5>

                        <div class="kasir-order__empty" id="order-empty">Klik produk untuk menambahkannya.</div>

                        <table id="order-table" style="display:none">
                            <thead>
                                <tr>
                                    <th style="text-align:left">Produk</th>
                                    <th>Jumlah</th>
                                    <th style="text-align:right">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="order-rows"></tbody>
                        </table>

                        <ul>
                            <li>Total <span id="order-total">Rp0</span></li>
                        </ul>

                        <div class="kasir-methods">
                            @foreach ($methods as $code => $label)
                                <label>
                                    <input type="radio" name="method" value="{{ $code }}" @checked($loop->first)>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div class="checkout__input" id="cash-box">
                            <p>Uang diterima</p>
                            <input type="text" id="paid-display" inputmode="numeric" autocomplete="off" placeholder="0">
                            <button type="button" class="kasir-exact" id="btn-exact">Uang pas</button>
                        </div>

                        <ul id="change-row">
                            <li>Kembalian <span id="order-change">Rp0</span></li>
                        </ul>

                        <div class="kasir-error" id="pay-error"></div>

                        <button type="button" class="primary-btn" id="btn-pay">PROSES TRANSAKSI</button>
                        <button type="button" class="primary-btn cart-btn" id="btn-clear">KOSONGKAN</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Form yang benar-benar dikirim ke server; isinya diisi oleh script di bawah --}}
    <form id="pay-form" method="POST" action="{{ route('kasir.store') }}" style="display:none">
        @csrf
        <div id="pay-items"></div>
        <input type="hidden" name="payment_method" id="f-method">
        <input type="hidden" name="paid_amount" id="f-paid">
        @if ($order)
            <input type="hidden" name="order_id" value="{{ $order->id }}">
        @endif
    </form>
@endsection

@push('scripts')
    <script>
        $(function () {
            'use strict';

            var PRODUCTS = @json($products);
            var STORE_KEY = 'kasir_cart_v2';
            var ORDER = @json($order ? $order->id : null);   // terisi = sedang memproses pesanan online
            var PREFILL = @json($prefill);                    // isi pesanan: [{id, unit, qty, name}]

            var byId = {};
            PRODUCTS.forEach(function (p) { byId[p.id] = p; });

            var cart = {};        // { "idProduk:satuan": jumlah }, mis. {"12:pcs": 2, "12:pack": 1}
            var total = 0;
            var category = 'all';
            var term = '';

            /* ---------- helper ---------- */
            function thousands(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function rupiah(n) { return 'Rp' + thousands(Math.round(n)); }
            function digits(s) { return String(s || '').replace(/\D/g, ''); }
            function method() { return $('input[name="method"]:checked').val(); }
            function paidValue() { return parseInt(digits($('#paid-display').val()), 10) || 0; }

            function showError(msg) { $('#pay-error').text(msg).show(); }
            function clearError() { $('#pay-error').hide().text(''); }

            /* ---------- pcs & pack (stok selalu dalam pcs) ---------- */
            function keyOf(id, unit) { return id + ':' + unit; }
            function parseKey(key) { var parts = String(key).split(':'); return { id: parts[0], unit: parts[1] }; }
            function supports(p, unit) { return unit === 'pcs' || (unit === 'pack' && p.pack_size > 1 && p.pack_price > 0); }
            function pcsPer(p, unit) { return unit === 'pack' ? p.pack_size : 1; }
            function priceOf(p, unit) { return unit === 'pack' ? p.pack_price : p.price; }
            function unitLabel(p, unit) { return unit === 'pack' ? 'Pack (isi ' + p.pack_size + ')' : 'Pcs'; }

            // Jumlah maksimum satuan ini = (stok - pcs yang sudah dipakai satuan lain) / isi per satuan
            function maxQty(p, unit) {
                var other = unit === 'pack' ? 'pcs' : 'pack';
                var usedByOther = supports(p, other) ? (cart[keyOf(p.id, other)] || 0) * pcsPer(p, other) : 0;
                return Math.floor(Math.max(0, p.stock - usedByOther) / pcsPer(p, unit));
            }

            /* ---------- simpan di browser supaya refresh tidak menghapus transaksi ---------- */
            function save() {
                if (ORDER) { return; }   // transaksi dari pesanan online tidak disimpan di browser (cegah tercatat dua kali)
                try { localStorage.setItem(STORE_KEY, JSON.stringify(cart)); } catch (e) { /* abaikan */ }
            }

            function load() {
                try {
                    var saved = JSON.parse(localStorage.getItem(STORE_KEY) || '{}');

                    Object.keys(saved).forEach(function (key) {
                        var k = parseKey(key);
                        var p = byId[k.id];
                        var q = parseInt(saved[key], 10);
                        if (p && q > 0 && supports(p, k.unit)) { cart[key] = q; }
                    });

                    // sesuaikan dengan stok terbaru
                    Object.keys(cart).forEach(function (key) {
                        var k = parseKey(key);
                        var max = maxQty(byId[k.id], k.unit);
                        if (max < 1) { delete cart[key]; } else { cart[key] = Math.min(cart[key], max); }
                    });
                } catch (e) { cart = {}; }
            }

            // Isi keranjang dari pesanan online; sesuaikan dengan stok & ketersediaan sekarang
            function loadPrefill() {
                var notes = [];

                PREFILL.forEach(function (it) {
                    var p = byId[it.id];
                    if (!p || !supports(p, it.unit)) { notes.push(it.name + ' (tidak tersedia)'); return; }

                    var key = keyOf(p.id, it.unit);
                    cart[key] = (cart[key] || 0) + (parseInt(it.qty, 10) || 0);

                    var max = maxQty(p, it.unit);
                    if (max < 1) {
                        delete cart[key];
                        notes.push(it.name + ' (stok habis)');
                    } else if (cart[key] > max) {
                        cart[key] = max;
                        notes.push(it.name + ' (stok hanya cukup ' + max + ' ' + it.unit + ')');
                    }
                });

                if (notes.length) { showError('Disesuaikan dengan stok: ' + notes.join(', ') + '.'); }
            }

            /* ---------- daftar produk ---------- */
            function renderProducts() {
                var $grid = $('#kasir-products').empty();

                var list = PRODUCTS.filter(function (p) {
                    var okCat = category === 'all' || p.categories.indexOf(parseInt(category, 10)) !== -1;
                    var okTerm = !term || (p.name + ' ' + p.shelf + ' ' + p.storage).toLowerCase().indexOf(term) !== -1;
                    return okCat && okTerm;
                });

                $('#kasir-empty').toggle(list.length === 0);

                list.forEach(function (p) {
                    var hasPack = p.pack_size > 1 && p.pack_price > 0;
                    var $card = $('<div class="kasir-product">').attr('data-id', p.id).toggleClass('is-out', p.stock < 1);

                    if (p.discount > 0) {
                        $card.append($('<span class="kasir-product__badge">').text('-' + p.discount + '%'));
                    }
                    $card.append($('<img>').attr({ src: p.image, alt: '' }));

                    var $price = $('<h5>');
                    if (p.discount > 0) { $price.append($('<del>').text(rupiah(p.original_price))); }
                    $price.append(document.createTextNode(rupiah(p.price)));
                    if (hasPack) { $price.append($('<small>').text(' / pcs')); }

                    var $text = $('<div class="kasir-product__text">').append(
                        $('<h6>').text(p.name),
                        $price,
                        $('<small>').text(p.stock < 1 ? 'Stok habis' : 'Stok: ' + p.stock + ' pcs')
                    );

                    // lokasi barang: rak display (tebal) + area stok kalau ada
                    if (p.shelf || p.storage) {
                        var loc = $('<small class="kasir-product__loc">').append($('<i class="fa fa-map-marker">'));
                        loc.append(document.createTextNode(' ' + (p.shelf || '-')));
                        if (p.storage) { loc.append(document.createTextNode(' \u00b7 Stok: ' + p.storage)); }
                        $text.append(loc);
                    }

                    // klik kartu = tambah 1 pcs; tombol ini = tambah 1 pack
                    if (hasPack) {
                        $text.append($('<button type="button" class="kasir-product__pack">')
                            .attr('data-id', p.id)
                            .prop('disabled', p.stock < p.pack_size)
                            .text('+ Pack (isi ' + p.pack_size + ') ' + rupiah(p.pack_price)));
                    }

                    $card.append($text);
                    $grid.append($('<div class="col-lg-4 col-md-4 col-6">').append($card));
                });
            }

            /* ---------- transaksi ---------- */
            function renderChange() {
                var cash = method() === 'cash';
                $('#cash-box, #change-row').toggle(cash);
                if (cash) { $('#order-change').text(rupiah(Math.max(0, paidValue() - total))); }
            }

            function renderOrder() {
                var keys = Object.keys(cart);
                var $rows = $('#order-rows').empty();
                total = 0;

                keys.forEach(function (key) {
                    var k = parseKey(key);
                    var p = byId[k.id];
                    var q = cart[key];
                    var price = priceOf(p, k.unit);
                    var sub = price * q;
                    total += sub;

                    var $qty = $('<div class="pro-qty">').append(
                        $('<span class="dec qtybtn">').text('-'),
                        $('<input type="text" inputmode="numeric">').val(q),
                        $('<span class="inc qtybtn">').text('+')
                    );

                    $rows.append($('<tr>').attr('data-key', key).append(
                        $('<td class="name">').append(
                            $('<strong>').text(p.name),
                            $('<small>').text(unitLabel(p, k.unit) + ' \u00b7 ' + rupiah(price))
                        ),
                        $('<td>').append($qty),
                        $('<td class="sub">').text(rupiah(sub)),
                        $('<td class="rm">').append($('<span class="icon_close" title="Hapus">'))
                    ));
                });

                $('#order-empty').toggle(keys.length === 0);
                $('#order-table').toggle(keys.length > 0);
                $('#order-total').text(rupiah(total));
                renderChange();
            }

            function setQty(key, q) {
                var k = parseKey(key);
                var p = byId[k.id];
                if (!p || !supports(p, k.unit)) { return; }

                q = parseInt(q, 10) || 0;
                var max = maxQty(p, k.unit);
                if (q > max) {
                    q = max;
                    showError('Stok ' + p.name + ' tinggal ' + p.stock + ' pcs.');
                }

                if (q < 1) { delete cart[key]; } else { cart[key] = q; }
                save();
                renderOrder();
            }

            function addItem(id, unit) {
                var p = byId[id];
                if (!p || !supports(p, unit) || p.stock < pcsPer(p, unit)) { return; }
                clearError();
                var key = keyOf(id, unit);
                setQty(key, (cart[key] || 0) + 1);
            }

            /* ---------- event ---------- */
            $('#kasir-search').on('input', function () {
                term = $.trim($(this).val()).toLowerCase();
                renderProducts();
            });

            $('.featured__controls li').on('click', function () {
                category = String($(this).data('cat'));
                renderProducts();
            });

            // klik kartu = 1 pcs
            $('#kasir-products').on('click', '.kasir-product', function (e) {
                if ($(e.target).closest('.kasir-product__pack').length) { return; }
                addItem($(this).data('id'), 'pcs');
            });

            // tombol "+ Pack" = 1 pack
            $('#kasir-products').on('click', '.kasir-product__pack', function () {
                addItem($(this).data('id'), 'pack');
            });

            $('#order-rows').on('click', '.qtybtn', function () {
                var key = $(this).closest('tr').attr('data-key');
                clearError();
                setQty(key, (cart[key] || 0) + ($(this).hasClass('inc') ? 1 : -1));
            });

            $('#order-rows').on('change', '.pro-qty input', function () {
                var key = $(this).closest('tr').attr('data-key');
                var v = digits($(this).val());
                clearError();
                setQty(key, v === '' ? cart[key] : v);
            });

            $('#order-rows').on('click', '.rm span', function () {
                setQty($(this).closest('tr').attr('data-key'), 0);
            });

            $('input[name="method"]').on('change', function () {
                clearError();
                renderChange();
            });

            $('#paid-display').on('input', function () {
                var d = digits($(this).val());
                $(this).val(d ? thousands(parseInt(d, 10)) : '');
                renderChange();
            });

            $('#btn-exact').on('click', function () {
                $('#paid-display').val(total > 0 ? thousands(total) : '');
                renderChange();
            });

            $('#btn-clear').on('click', function () {
                if (!Object.keys(cart).length) { return; }
                if (!window.confirm('Kosongkan transaksi ini?')) { return; }
                cart = {};
                clearError();
                save();
                renderOrder();
            });

            $('#btn-pay').on('click', function () {
                clearError();

                var keys = Object.keys(cart);
                var m = method();
                var paid = paidValue();

                if (!keys.length) { return showError('Belum ada barang di transaksi.'); }
                if (m === 'cash' && paid < total) { return showError('Uang diterima kurang dari total.'); }

                // dikirim sebagai items[idProduk][satuan] = jumlah
                var $items = $('#pay-items').empty();
                keys.forEach(function (key) {
                    var k = parseKey(key);
                    $items.append($('<input type="hidden">').attr({ name: 'items[' + k.id + '][' + k.unit + ']', value: cart[key] }));
                });
                $('#f-method').val(m);
                $('#f-paid').val(m === 'cash' ? paid : '');

                $(this).prop('disabled', true).text('MEMPROSES...');
                $('#pay-form').trigger('submit');
            });

            // Tombol "Back" dari struk: muat ulang supaya tampilan tidak basi
            $(window).on('pageshow', function (e) {
                if (e.originalEvent && e.originalEvent.persisted) { window.location.reload(); }
            });

            /* ---------- mulai ---------- */
            if (ORDER) { loadPrefill(); } else { load(); }
            renderProducts();
            renderOrder();
        });
    </script>
@endpush
