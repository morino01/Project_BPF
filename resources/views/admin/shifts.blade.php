@extends('layouts.admin')

@section('title', 'Riwayat Shift | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Riwayat Shift Kasir',
        'parent'  => ['url' => route('admin.dashboard'), 'label' => 'Dashboard'],
        'current' => 'Shift',
    ])

    <section class="admin" style="padding-top:50px">
        <div class="container">

            @if ($open)
                <div class="alert alert-info">
                    <b>Shift sedang berjalan:</b> {{ $open->cashier->name ?? '-' }}, sejak {{ $open->local_opened_at->format('d/m/Y H:i') }},
                    kas awal {{ \App\Models\Product::rupiah($open->opening_cash) }}.
                </div>
            @else
                <div class="alert alert-warning">Tidak ada shift yang berjalan. Kasir belum bisa menyimpan transaksi.</div>
            @endif

            @if ($shifts->isEmpty())
                <div class="text-center py-5"><h4>Belum ada shift.</h4></div>
            @else
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align:left">Kasir</th>
                                <th>Dibuka</th>
                                <th>Ditutup</th>
                                <th style="text-align:right">Kas awal</th>
                                <th style="text-align:right">+ Tunai</th>
                                <th style="text-align:right">&minus; Keluar</th>
                                <th style="text-align:right">Seharusnya</th>
                                <th style="text-align:right">Fisik</th>
                                <th>Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shifts as $shift)
                                @php($diff = (int) $shift->difference)
                                <tr>
                                    <td style="text-align:left">
                                        {{ $shift->cashier->name ?? '-' }}
                                        @if ($shift->closed_by && (int) $shift->closed_by !== (int) $shift->user_id)
                                            <small class="d-block" style="color:#6f6f6f">ditutup {{ $shift->closer->name ?? '-' }}</small>
                                        @endif
                                        @if ($shift->note)
                                            <small class="d-block" style="color:#6f6f6f">&ldquo;{{ $shift->note }}&rdquo;</small>
                                        @endif
                                    </td>
                                    <td>{{ $shift->local_opened_at->format('d/m H:i') }}</td>
                                    <td>{{ $shift->local_closed_at ? $shift->local_closed_at->format('d/m H:i') : 'Berjalan' }}</td>
                                    <td style="text-align:right">
                                        {{ \App\Models\Product::rupiah($shift->opening_cash) }}
                                        @if ($shift->previous_closing_cash !== null && (int) $shift->previous_closing_cash !== (int) $shift->opening_cash)
                                            <small class="d-block" style="color:#dd2222" title="Kas akhir shift sebelumnya berbeda dengan kas awal ini">
                                                &#9888; sebelumnya {{ \App\Models\Product::rupiah($shift->previous_closing_cash) }}
                                            </small>
                                        @endif
                                    </td>
                                    @if ($shift->closed_at)
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah((int) $shift->cash_sales) }}</td>
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah((int) $shift->cash_expenses) }}</td>
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah((int) $shift->expected_cash) }}</td>
                                        <td style="text-align:right">{{ \App\Models\Product::rupiah((int) $shift->closing_cash) }}</td>
                                        <td>
                                            @if ($diff === 0)
                                                <span class="stock-badge">Pas</span>
                                            @elseif ($diff > 0)
                                                <span class="stock-badge low">Lebih {{ \App\Models\Product::rupiah($diff) }}</span>
                                            @else
                                                <span class="stock-badge out">Kurang {{ \App\Models\Product::rupiah(abs($diff)) }}</span>
                                            @endif
                                        </td>
                                    @else
                                        <td colspan="5" style="text-align:center;color:#6f6f6f">shift masih berjalan</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $shifts->links('vendor.pagination.ogani') }}
            @endif
        </div>
    </section>
@endsection
