@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_number.' | '.config('shop.name'))

@section('content')
    <x-hero :normal="true" />

    @include('partials.breadcrumb', ['title' => 'Pesanan Diterima', 'current' => $order->order_number])

    <section class="checkout spad">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7 col-md-10">
                    <div class="checkout__order">
                        <h4>Nomor pesanan: {{ $order->order_number }}</h4>

                        @if ($order->status === 'pending')
                            <p style="color:#1c1c1c">
                                Terima kasih, <b>{{ $order->customer_name }}</b>! Pesananmu sudah masuk ke kasir.
                                Sebutkan nomor pesanan atau namamu di kasir, lalu lakukan pembayaran.
                            </p>
                        @elseif ($order->status === 'completed')
                            <p style="color:#1c1c1c">Pesanan ini sudah selesai diproses kasir. Terima kasih sudah berbelanja!</p>
                        @else
                            <p style="color:#dd2222">Pesanan ini dibatalkan. Hubungi kasir kalau ini tidak sesuai.</p>
                        @endif

                        <div class="checkout__order__products">Produk <span>Total</span></div>
                        <ul>
                            @foreach ($order->items as $item)
                                <li>
                                    {{ $item->quantity }} &times; {{ $item->product_name }}
                                    <small style="display:block;line-height:18px;margin-top:-8px;margin-bottom:8px">{{ $item->unit_label }}</small>
                                    <span>{{ \App\Models\Product::rupiah($item->subtotal) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="checkout__order__total">Total <span>{{ $order->formatted_total }}</span></div>

                        <ul style="margin-bottom:20px">
                            <li>Status <span>{{ $order->status_label }}</span></li>
                            <li>Dipesan <span>{{ $order->local_time->format('d/m/Y H:i') }}</span></li>
                        </ul>

                        <p style="font-size:14px;color:#6f6f6f">Simpan halaman ini atau catat nomor pesanan di atas untuk melihat status pesananmu.</p>
                        <a href="{{ route('shop.index') }}" class="site-btn" style="display:block;text-align:center">KEMBALI BERBELANJA</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
