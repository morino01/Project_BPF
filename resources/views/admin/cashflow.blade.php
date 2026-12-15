@extends('layouts.admin')

@section('title', 'Arus Kas | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Arus Kas',
        'parent'  => ['url' => route('admin.dashboard'), 'label' => 'Dashboard'],
        'current' => 'Arus kas',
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

            <form method="GET" action="{{ route('admin.cashflow') }}" class="admin-filter">
                <div class="row">
                    <div class="col-md-4 admin-filter__field">
                        <label for="from">Dari tanggal</label>
                        <input type="date" id="from" name="from" value="{{ $from }}">
                    </div>
                    <div class="col-md-4 admin-filter__field">
                        <label for="to">Sampai tanggal</label>
                        <input type="date" id="to" name="to" value="{{ $to }}">
                    </div>
                    <div class="col-md-4 admin-filter__actions" style="padding-top:28px">
                        <button type="submit" class="site-btn">TAMPILKAN</button>
                        <a href="{{ route('admin.cashflow', ['from' => $from, 'to' => $to, 'export' => 1]) }}">Unduh CSV (Excel)</a>
                    </div>
                </div>
            </form>

            {{-- ================= RINGKASAN ================= --}}
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Uang masuk (penjualan)</span>
                        <strong class="sm">{{ \App\Models\Product::rupiah($totals['in']) }}</strong>
                        <small>tunai {{ \App\Models\Product::rupiah($totals['cash']) }} &middot; non-tunai {{ \App\Models\Product::rupiah($totals['noncash']) }}</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Uang keluar (pengeluaran)</span>
                        <strong class="sm" style="color:#dd2222">{{ \App\Models\Product::rupiah($totals['out']) }}</strong>
                        <small>dari semua pengeluaran yang dicatat</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Selisih (masuk &minus; keluar)</span>
                        <strong class="sm" style="color:{{ $totals['net'] < 0 ? '#dd2222' : '#7fad39' }}">{{ $totals['net'] < 0 ? '-' : '' }}{{ \App\Models\Product::rupiah(abs($totals['net'])) }}</strong>
                        <small>{{ $totals['net'] < 0 ? 'pengeluaran lebih besar dari penjualan' : 'penjualan melebihi pengeluaran' }}</small>
                    </div>
                </div>
            </div>

            <div class="row">
                {{-- ================= PER HARI ================= --}}
                <div class="col-lg-8">
                    <h4 class="admin__title">Per hari</h4>
                    <div class="shoping__cart__table kasir-table">
                        <table>
                            <thead>
                                <tr>
                                    <th style="text-align:left">Tanggal</th>
                                    <th style="text-align:right">Tunai</th>
                                    <th style="text-align:right">Non-tunai</th>
                                    <th style="text-align:right">Masuk</th>
                                    <th style="text-align:right">Keluar</th>
                                    <th style="text-align:right">Selisih</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr @if ($row['in'] === 0 && $row['out'] === 0) style="opacity:.5" @endif>
                                        <td style="text-align:left">{{ $row['date'] }}</td>
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah($row['cash']) }}</td>
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah($row['noncash']) }}</td>
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah($row['in']) }}</td>
                                        <td style="text-align:right;color:#dd2222">{{ \App\Models\Product::rupiah($row['out']) }}</td>
                                        <td class="total" style="text-align:right;color:{{ $row['net'] < 0 ? '#dd2222' : '#1c1c1c' }}">{{ $row['net'] < 0 ? '-' : '' }}{{ \App\Models\Product::rupiah(abs($row['net'])) }}</td>
                                    </tr>
                                @endforeach
                                <tr style="font-weight:700">
                                    <td style="text-align:left">TOTAL</td>
                                    <td style="text-align:right">{{ \App\Models\Product::rupiah($totals['cash']) }}</td>
                                    <td style="text-align:right">{{ \App\Models\Product::rupiah($totals['noncash']) }}</td>
                                    <td style="text-align:right">{{ \App\Models\Product::rupiah($totals['in']) }}</td>
                                    <td style="text-align:right">{{ \App\Models\Product::rupiah($totals['out']) }}</td>
                                    <td style="text-align:right">{{ $totals['net'] < 0 ? '-' : '' }}{{ \App\Models\Product::rupiah(abs($totals['net'])) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ================= PENGELUARAN PER KATEGORI ================= --}}
                <div class="col-lg-4">
                    <h4 class="admin__title">Pengeluaran per kategori</h4>
                    <table class="admin-table">
                        <thead>
                            <tr><th style="text-align:left">Kategori</th><th class="num">Jumlah</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($byCategory as $cat)
                                <tr>
                                    <td>{{ $cat['label'] }} <small style="color:#6f6f6f">({{ $cat['count'] }}x)</small></td>
                                    <td class="num">{{ \App\Models\Product::rupiah($cat['amount']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="empty">Tidak ada pengeluaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
