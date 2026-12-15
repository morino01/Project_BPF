@extends('layouts.app')

@section('title', 'Checkout | '.config('shop.name'))

@section('content')
    <x-hero :normal="true" />

    @include('partials.breadcrumb', [
        'title'   => 'Checkout',
        'parent'  => ['url' => route('cart.index'), 'label' => 'Shopping Cart'],
        'current' => 'Checkout',
    ])

    <section class="checkout spad">
        <div class="container">

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="checkout__form">
                <h4>Data Pemesan</h4>
                <form method="POST" action="{{ route('checkout.store') }}" novalidate>
                    @csrf
                    <div class="row">
                        <div class="col-lg-8 col-md-6">
                            <div class="checkout__input">
                                <p>Nama<span>*</span></p>
                                <input type="text" name="customer_name" value="{{ old('customer_name') }}" style="color:#1c1c1c"
                                       maxlength="100" required autocomplete="name" placeholder="Nama kamu">
                            </div>

                            <div class="checkout__input">
                                <p>Nomor HP / WhatsApp</p>
                                <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" style="color:#1c1c1c"
                                       maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx (opsional)">
                            </div>

                            <div class="checkout__input">
                                <p>Catatan untuk kasir</p>
                                <input type="text" name="note" value="{{ old('note') }}" style="color:#1c1c1c"
                                       maxlength="200" placeholder="Opsional">
                            </div>

                            <p style="color:#6f6f6f">
                                Pesanan akan diterima kasir. <b>Pembayaran dilakukan di kasir</b>
                                (tunai, QRIS, atau transfer) saat kamu mengambil barang.
                            </p>
                        </div>

                        <div class="col-lg-4 col-md-6">
                            <div class="checkout__order">
                                <h4>Pesanan Kamu</h4>
                                <div class="checkout__order__products">Produk <span>Total</span></div>
                                <ul>
                                    @foreach ($lines as $line)
                                        <li>
                                            {{ $line['quantity'] }} &times; {{ $line['product']->name }}
                                            <small style="display:block;line-height:18px;margin-top:-8px;margin-bottom:8px">{{ $line['product']->unitLabel($line['unit']) }}</small>
                                            <span>{{ \App\Models\Product::rupiah($line['subtotal']) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="checkout__order__total">Total <span>{{ \App\Models\Product::rupiah($total) }}</span></div>
                                <button type="submit" class="site-btn">KIRIM PESANAN</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
