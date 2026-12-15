@extends('layouts.kasir')

@section('title', 'Riwayat Transaksi | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Riwayat Transaksi',
        'parent'  => ['url' => route('kasir.index'), 'label' => 'Kasir'],
        'current' => 'Riwayat',
    ])

    <section class="kasir" style="padding-top:50px">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Transaksi hari ini</span>
                        <strong>{{ $todayCount }}</strong>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="kasir-stat">
                        <span>Penjualan hari ini</span>
                        <strong>{{ \App\Models\Product::rupiah($todayTotal) }}</strong>
                    </div>
                </div>
            </div>

            @if ($sales->isEmpty())
                <div class="text-center py-5">
                    <h4 class="mb-4">Belum ada transaksi.</h4>
                    <a href="{{ route('kasir.index') }}" class="primary-btn">MULAI TRANSAKSI</a>
                </div>
            @else
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align:left">Invoice</th>
                                <th>Waktu</th>
                                <th>Kasir</th>
                                <th>Item</th>
                                <th>Metode</th>
                                <th style="text-align:right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sales as $sale)
                                <tr class="{{ $sale->is_voided ? 'sale-voided' : '' }}">
                                    <td style="text-align:left"><a href="{{ route('kasir.receipt', $sale) }}">{{ $sale->invoice_number }}</a></td>
                                    <td>{{ $sale->local_time->format('d/m/Y H:i') }}</td>
                                    <td>{{ $sale->cashier->name ?? '-' }}</td>
                                    <td>{{ $sale->items_count }}</td>
                                    <td>{{ $sale->method_label }}</td>
                                    <td class="total" style="text-align:right">{{ $sale->formatted_total }}@if ($sale->is_voided) <span class="stock-badge void">BATAL</span>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $sales->links('vendor.pagination.ogani') }}
            @endif
        </div>
    </section>
@endsection
