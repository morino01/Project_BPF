@extends('layouts.kasir')

@section('title', 'Struk '.$sale->invoice_number.' | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Struk Pembayaran',
        'parent'  => ['url' => route('kasir.index'), 'label' => 'Kasir'],
        'current' => $sale->invoice_number,
    ])

    <section class="kasir" style="padding-top:50px">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 offset-lg-3 col-md-8 offset-md-2">

                    <div class="kasir-receipt">
                        <div class="kasir-receipt__head">
                            <img src="{{ asset('img/logo.png').'?v=2' }}" height="40" alt="{{ config('shop.name') }}">
                            <p>{{ $sale->invoice_number }}</p>
                            @if ($sale->is_voided)
                                <p><span class="stock-badge void">TRANSAKSI DIBATALKAN</span> {{ $sale->voided_at->copy()->timezone(\App\Models\Sale::TIMEZONE)->format('d/m/Y H:i') }}</p>
                            @endif
                            <p>{{ $sale->local_time->format('d/m/Y H:i') }} &middot; Kasir: {{ $sale->cashier->name ?? '-' }}</p>
                            @if ($sale->order)
                                <p>Pesanan online: {{ $sale->order->order_number }} &middot; a.n. {{ $sale->order->customer_name }}</p>
                            @endif
                        </div>

                        <table>
                            <tbody>
                                @foreach ($sale->items as $item)
                                    <tr>
                                        <td>
                                            {{ $item->product_name }}
                                            <small>{{ $item->quantity }} {{ $item->unit }} x {{ \App\Models\Product::rupiah($item->price) }}</small>
                                        </td>
                                        <td class="sub">{{ \App\Models\Product::rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <ul class="kasir-receipt__sum">
                            <li class="grand">Total <span>{{ $sale->formatted_total }}</span></li>
                            <li>Metode <span>{{ $sale->method_label }}</span></li>
                            @if ($sale->payment_method === 'cash')
                                <li>Uang diterima <span>{{ \App\Models\Product::rupiah($sale->paid_amount) }}</span></li>
                                <li>Kembalian <span>{{ \App\Models\Product::rupiah($sale->change_amount) }}</span></li>
                            @endif
                        </ul>

                        <p class="kasir-receipt__thanks">Terima kasih sudah berbelanja!</p>
                    </div>

                    <div class="kasir-actions kasir-noprint">
                        <a href="#" class="primary-btn" onclick="window.print(); return false;">CETAK STRUK</a>
                        <a href="{{ route('kasir.index') }}" class="primary-btn cart-btn">TRANSAKSI BARU</a>
                    </div>

                </div>
            </div>
        </div>
    </section>
@endsection

{{-- Kosongkan transaksi tersimpan di browser hanya saat struk BARU dibuat (bukan saat membuka struk lama dari riwayat) --}}
@if (session('success'))
    @push('scripts')
        <script>
            try { localStorage.removeItem('kasir_cart_v1'); localStorage.removeItem('kasir_cart_v2'); } catch (e) { /* abaikan */ }
        </script>
    @endpush
@endif
