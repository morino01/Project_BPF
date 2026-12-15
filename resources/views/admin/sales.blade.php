@extends('layouts.admin')

@section('title', 'Data Penjualan | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Data Penjualan',
        'parent'  => ['url' => route('admin.dashboard'), 'label' => 'Dashboard'],
        'current' => 'Penjualan',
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

            {{-- ================= FILTER ================= --}}
            <form method="GET" action="{{ route('admin.sales') }}" class="admin-filter">
                <div class="row">
                    <div class="col-lg-3 col-md-6 admin-filter__field">
                        <label for="from">Dari tanggal</label>
                        <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
                    </div>
                    <div class="col-lg-3 col-md-6 admin-filter__field">
                        <label for="to">Sampai tanggal</label>
                        <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
                    </div>
                    <div class="col-lg-3 col-md-6 admin-filter__field">
                        <label for="cashier">Kasir</label>
                        <select id="cashier" name="cashier">
                            <option value="">Semua kasir</option>
                            @foreach ($cashiers as $cashier)
                                <option value="{{ $cashier->id }}" @selected(($filters['cashier'] ?? '') == $cashier->id)>{{ $cashier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6 admin-filter__field">
                        <label for="method">Metode</label>
                        <select id="method" name="method">
                            <option value="">Semua metode</option>
                            @foreach ($methods as $code => $label)
                                <option value="{{ $code }}" @selected(($filters['method'] ?? '') === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-6 col-md-12 admin-filter__field">
                        <label for="q">Nomor invoice</label>
                        <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: INV-20261115" autocomplete="off">
                    </div>
                    <div class="col-lg-6 col-md-12 admin-filter__actions" style="padding-top:28px">
                        <button type="submit" class="site-btn">TERAPKAN</button>
                        <a href="{{ route('admin.sales') }}">Reset</a>
                    </div>
                </div>
            </form>

            {{-- ================= RINGKASAN HASIL FILTER ================= --}}
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Jumlah transaksi</span>
                        <strong>{{ number_format($count, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="kasir-stat">
                        <span>Total penjualan</span>
                        <strong>{{ \App\Models\Product::rupiah($revenue) }}</strong>
                    </div>
                </div>
            </div>

            {{-- ================= TABEL ================= --}}
            @if ($sales->isEmpty())
                <div class="text-center py-5">
                    <h4>Tidak ada transaksi yang cocok.</h4>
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
                                    <td style="text-align:left"><a href="{{ route('admin.sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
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
