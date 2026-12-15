@extends('layouts.app')

@section('title', 'Shopping Cart | '.config('shop.name'))

@section('content')
    <x-hero :normal="true" />

    @include('partials.breadcrumb', ['title' => 'Shopping Cart', 'current' => 'Shopping Cart'])

    <section class="shoping-cart spad">
        <div class="container">
            @if ($lines->isEmpty())
                <div class="row">
                    <div class="col-lg-12 text-center py-5">
                        <h4 class="mb-4">Keranjang kamu masih kosong.</h4>
                        <a href="{{ route('shop.index') }}" class="primary-btn">CONTINUE SHOPPING</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('cart.update') }}" id="cart-form">
                    @csrf
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="shoping__cart__table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th class="shoping__product">Products</th>
                                            <th>Price</th>
                                            <th>Quantity</th>
                                            <th>Total</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($lines as $line)
                                            @php($product = $line['product'])
                                            <tr>
                                                <td class="shoping__cart__item">
                                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                                    <h5><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h5>
                                                    <small style="display:block;color:#6f6f6f">{{ $product->unitLabel($line['unit']) }}</small>
                                                </td>
                                                <td class="shoping__cart__price">{{ \App\Models\Product::rupiah($line['unit_price']) }}</td>
                                                <td class="shoping__cart__quantity">
                                                    <div class="quantity">
                                                        <div class="pro-qty">
                                                            <input type="text" name="quantity[{{ $line['key'] }}]" value="{{ $line['quantity'] }}">
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="shoping__cart__total">{{ \App\Models\Product::rupiah($line['subtotal']) }}</td>
                                                <td class="shoping__cart__item__close">
                                                    <span class="icon_close js-post" data-url="{{ route('cart.remove', $product) }}?unit={{ $line['unit'] }}" title="Hapus"></span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="shoping__cart__btns">
                                <a href="{{ route('shop.index') }}" class="primary-btn cart-btn">CONTINUE SHOPPING</a>
                                <button type="submit" class="primary-btn cart-btn cart-btn-right">
                                    <span class="icon_loading"></span> UPDATE CART
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="row">
                    <div class="col-lg-6 offset-lg-6">
                        <div class="shoping__checkout">
                            <h5>Cart Total</h5>
                            <ul>
                                <li>Subtotal <span>{{ \App\Models\Product::rupiah($total) }}</span></li>
                                <li>Total <span>{{ \App\Models\Product::rupiah($total) }}</span></li>
                            </ul>
                            <a href="{{ route('checkout.create') }}" class="primary-btn">PROCEED TO CHECKOUT</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // Simpan otomatis ~0,7 detik setelah jumlah diubah, supaya harga & total langsung ikut berubah.
        (function () {
            var timer;
            var $form = $('#cart-form');

            function scheduleSubmit() {
                clearTimeout(timer);
                timer = setTimeout(function () { $form.trigger('submit'); }, 700);
            }

            $form.on('click', '.qtybtn', scheduleSubmit);          // tombol + dan -
            $form.on('change', '.pro-qty input', scheduleSubmit);  // ketik angka lalu pindah fokus
        })();
    </script>
@endpush