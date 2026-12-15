@extends('layouts.admin')

@section('title', 'Dashboard Admin | '.config('shop.name'))

@section('content')
    <section class="admin">
        <div class="container">

            {{-- ================= RINGKASAN ================= --}}
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Penjualan hari ini</span>
                        <strong class="sm">{{ \App\Models\Product::rupiah($today['revenue']) }}</strong>
                        <small>{{ $today['count'] }} transaksi</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Penjualan bulan ini ({{ $monthName }})</span>
                        <strong class="sm">{{ \App\Models\Product::rupiah($month['revenue']) }}</strong>
                        <small>{{ $month['count'] }} transaksi</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Rata-rata per transaksi (bulan ini)</span>
                        <strong class="sm">{{ \App\Models\Product::rupiah($month['count'] > 0 ? intdiv($month['revenue'], $month['count']) : 0) }}</strong>
                        <small>&nbsp;</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="kasir-stat">
                        <span>Data lengkap</span>
                        <strong class="sm"><a href="{{ route('admin.sales') }}">Lihat semua penjualan &rarr;</a></strong>
                        <small>Filter tanggal, kasir, metode</small>
                    </div>
                </div>
            </div>

            {{-- ================= PERLU PERHATIAN STOK ================= --}}
            <div class="admin-section">
                <h4 class="admin__title">
                    Perlu perhatian stok
                    <a href="{{ route('stock.index') }}">Buka halaman Stok</a>
                </h4>
                <div class="row">
                    @foreach ($attention as $group)
                        <div class="col-lg-4 col-md-4">
                            <div style="margin-bottom:14px">
                                <span style="color:#6f6f6f">{{ $group['label'] }}</span>
                                <div>
                                    <strong style="font-size:28px;color:{{ $group['count'] > 0 ? '#dd2222' : '#7fad39' }}">{{ $group['count'] }}</strong>
                                    <small style="color:#6f6f6f">produk</small>
                                </div>
                                <small style="color:#6f6f6f">{{ $group['hint'] }}</small>
                            </div>
                            @if ($group['count'] === 0)
                                <p style="color:#6f6f6f">Aman. 👍</p>
                            @else
                                <ul style="list-style:none;padding:0;margin:0 0 8px">
                                    @foreach ($group['items'] as $item)
                                        <li style="padding:4px 0;border-top:1px solid #ebebeb">
                                            {{ $item->name }}
                                            <small style="color:#6f6f6f">
                                                @if ($group['filter'] === 'expiring')
                                                    &middot; exp {{ $item->expiry_date->format('d/m/Y') }}
                                                @elseif ($group['filter'] === 'restock')
                                                    &middot; sisa {{ number_format((int) $item->stock, 0, ',', '.') }} pcs (min {{ (int) $item->min_stock }})
                                                @else
                                                    &middot; {{ number_format((int) $item->stock, 0, ',', '.') }} pcs
                                                @endif
                                            </small>
                                        </li>
                                    @endforeach
                                </ul>
                                <a href="{{ route('stock.index', ['filter' => $group['filter']]) }}">Lihat semua &rarr;</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ================= TAGIHAN SUPPLIER & SHIFT ================= --}}
            <div class="row">
                <div class="col-lg-8">
                    <div class="admin-section">
                        <h4 class="admin__title">
                            Tagihan supplier (lewat atau jatuh tempo &le; 7 hari)
                            <a href="{{ route('admin.bills') }}">Kelola tagihan</a>
                        </h4>
                        @if ($dueBills->isEmpty())
                            <p style="color:#6f6f6f">Tidak ada tagihan yang mendesak. 👍</p>
                        @else
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th style="text-align:left">Supplier</th>
                                        <th>Jatuh tempo</th>
                                        <th class="num">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dueBills as $bill)
                                        @php($due = $bill->due_status)
                                        <tr>
                                            <td>{{ $bill->supplier_name }}@if ($bill->invoice_number) <small style="color:#6f6f6f">({{ $bill->invoice_number }})</small>@endif</td>
                                            <td>
                                                {{ $bill->due_date->format('d/m/Y') }}
                                                <span @class(['stock-badge', 'out' => $due['level'] === 'late', 'low' => $due['level'] === 'soon'])>{{ $due['label'] }}</span>
                                            </td>
                                            <td class="num">{{ $bill->formatted_amount }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @if ($dueCount > $dueBills->count())
                                <p style="margin-top:8px;color:#6f6f6f">&hellip; dan {{ $dueCount - $dueBills->count() }} tagihan lain.</p>
                            @endif
                            <p style="margin-top:8px"><b>Total yang harus disiapkan: {{ \App\Models\Product::rupiah($dueTotal) }}</b></p>
                        @endif
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="admin-section">
                        <h4 class="admin__title">Shift kasir <a href="{{ route('admin.shifts') }}">Riwayat</a></h4>
                        @if ($openShift)
                            <p style="margin:0"><span class="stock-badge">Berjalan</span></p>
                            <p style="margin:8px 0 0">{{ $openShift->cashier->name ?? '-' }}<br>
                                <small style="color:#6f6f6f">sejak {{ $openShift->local_opened_at->format('d/m H:i') }} &middot; kas awal {{ \App\Models\Product::rupiah($openShift->opening_cash) }}</small></p>
                        @else
                            <p style="margin:0"><span class="stock-badge off">Belum dibuka</span></p>
                            <p style="margin:8px 0 0;color:#6f6f6f">Kasir belum membuka shift, jadi transaksi belum bisa disimpan.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ================= GRAFIK 7 HARI ================= --}}
            <div class="admin-section">
                <h4 class="admin__title">Penjualan 7 hari terakhir</h4>
                <div class="admin-chart">
                    @foreach ($days as $day)
                        <div class="admin-chart__col {{ $day['total'] === 0 ? 'is-zero' : '' }}"
                             title="{{ $day['label'] }}: {{ \App\Models\Product::rupiah($day['total']) }}">
                            <div class="admin-chart__plot">
                                <div class="admin-chart__bar" style="height: {{ $day['percent'] }}%"></div>
                            </div>
                            <span class="admin-chart__value">{{ $day['short'] }}</span>
                            <span class="admin-chart__label">{{ $day['weekday'] }}<br>{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ================= TERLARIS & METODE ================= --}}
            <div class="row">
                <div class="col-lg-7">
                    <div class="admin-section">
                        <h4 class="admin__title">Produk terlaris bulan ini</h4>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="text-align:left">Produk</th>
                                    <th class="num">Terjual</th>
                                    <th class="num">Omzet</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($topProducts as $row)
                                    <tr>
                                        <td>{{ $row->product_name }}</td>
                                        <td class="num">{{ number_format($row->qty, 0, ',', '.') }} {{ $row->unit }}</td>
                                        <td class="num">{{ \App\Models\Product::rupiah((int) $row->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="empty">Belum ada penjualan bulan ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="admin-section">
                        <h4 class="admin__title">Metode pembayaran bulan ini</h4>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="text-align:left">Metode</th>
                                    <th class="num">Transaksi</th>
                                    <th class="num">Omzet</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($byMethod as $row)
                                    <tr>
                                        <td>{{ $row->method_label }}</td>
                                        <td class="num">{{ $row->trx }}</td>
                                        <td class="num">{{ \App\Models\Product::rupiah((int) $row->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="empty">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ================= PER KASIR & TERBARU ================= --}}
            <div class="row">
                <div class="col-lg-5">
                    <div class="admin-section">
                        <h4 class="admin__title">Penjualan per kasir (bulan ini)</h4>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="text-align:left">Kasir</th>
                                    <th class="num">Transaksi</th>
                                    <th class="num">Omzet</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($byCashier as $row)
                                    <tr>
                                        <td>{{ $row->cashier->name ?? '-' }}</td>
                                        <td class="num">{{ $row->trx }}</td>
                                        <td class="num">{{ \App\Models\Product::rupiah((int) $row->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="empty">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="admin-section">
                        <h4 class="admin__title">
                            Transaksi terbaru
                            <a href="{{ route('admin.sales') }}">Lihat semua</a>
                        </h4>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="text-align:left">Invoice</th>
                                    <th>Waktu</th>
                                    <th class="num">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recent as $sale)
                                    <tr>
                                        <td><a href="{{ route('admin.sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
                                        <td>{{ $sale->local_time->format('d/m H:i') }}</td>
                                        <td class="num">{{ $sale->formatted_total }}@if ($sale->is_voided) <span class="stock-badge void">BATAL</span>@endif</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="empty">Belum ada transaksi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </section>
@endsection
