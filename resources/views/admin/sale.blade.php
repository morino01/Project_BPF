@extends('layouts.admin')

@section('title', 'Transaksi '.$sale->invoice_number.' | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Detail Transaksi',
        'parent'  => ['url' => route('admin.sales'), 'label' => 'Penjualan'],
        'current' => $sale->invoice_number,
    ])

    <section class="admin" style="padding-top:50px">
        <div class="container">
            <div class="row">

                <div class="col-lg-4">
                    <h4 class="admin__title">Informasi</h4>
                    <ul class="admin-info">
                        <li>Invoice <span>{{ $sale->invoice_number }}</span></li>
                        <li>Waktu <span>{{ $sale->local_time->format('d/m/Y H:i') }}</span></li>
                        <li>Kasir <span>{{ $sale->cashier->name ?? '-' }}</span></li>
                        @if ($sale->order)
                            <li>Pesanan online <span>{{ $sale->order->order_number }} ({{ $sale->order->customer_name }})</span></li>
                        @endif
                        <li>Metode <span>{{ $sale->method_label }}</span></li>
                        @if ($sale->payment_method === 'cash')
                            <li>Uang diterima <span>{{ \App\Models\Product::rupiah($sale->paid_amount) }}</span></li>
                            <li>Kembalian <span>{{ \App\Models\Product::rupiah($sale->change_amount) }}</span></li>
                        @endif
                        <li class="grand">Total <span>{{ $sale->formatted_total }}</span></li>
                        @if ($sale->is_voided)
                            <li>Status <span><span class="stock-badge void">BATAL</span></span></li>
                            <li>Dibatalkan oleh <span>{{ $sale->voider->name ?? '-' }}, {{ $sale->voided_at->copy()->timezone(\App\Models\Sale::TIMEZONE)->format('d/m/Y H:i') }}</span></li>
                            <li>Alasan <span>{{ $sale->void_reason }}</span></li>
                        @endif
                    </ul>
                    @if ($errors->any())
                        <div class="alert alert-danger" style="margin-top:12px">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif
                    @unless ($sale->is_voided)
                        <form method="POST" action="{{ route('admin.sales.void', $sale) }}" style="margin-bottom:14px"
                              onsubmit="var r = window.prompt('Alasan membatalkan transaksi ini? Stok barang akan dikembalikan.'); if (!r) { return false; } this.reason.value = r; return true;">
                            @csrf
                            <input type="hidden" name="reason" value="">
                            <button type="submit" class="admin-linkbtn danger">Batalkan transaksi</button>
                        </form>
                    @endunless
                    <a href="{{ route('admin.sales') }}" class="primary-btn cart-btn">&larr; KEMBALI</a>
                </div>

                <div class="col-lg-8">
                    <h4 class="admin__title">Barang ({{ $sale->items->count() }})</h4>
                    <div class="shoping__cart__table kasir-table">
                        <table>
                            <thead>
                                <tr>
                                    <th style="text-align:left">Produk</th>
                                    <th style="text-align:right">Harga / satuan</th>
                                    <th>Jumlah</th>
                                    <th style="text-align:right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sale->items as $item)
                                    <tr>
                                        <td style="text-align:left">{{ $item->product_name }}</td>
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah($item->price) }}</td>
                                        <td>{{ $item->quantity }} {{ $item->unit }}</td>
                                        <td class="total" style="text-align:right">{{ \App\Models\Product::rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </section>
@endsection
