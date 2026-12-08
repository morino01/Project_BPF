@extends('layouts.kasir')

@section('title', 'Shift Kasir | Ogani')

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Shift Kasir',
        'parent'  => ['url' => route('kasir.index'), 'label' => 'Kasir'],
        'current' => 'Shift',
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

            @if ($shift)
                {{-- ================= SHIFT BERJALAN ================= --}}
                <div class="admin__title">
                    Shift berjalan
                    <span style="float:right;font-size:14px;font-weight:400;color:#6f6f6f">
                        dibuka {{ $shift->cashier->name ?? '-' }}, {{ $shift->local_opened_at->format('d/m/Y H:i') }}
                    </span>
                </div>

                <div class="row">
                    <div class="col-lg-3 col-md-6">
                        <div class="kasir-stat">
                            <span>Kas awal (uang di laci)</span>
                            <strong class="sm">{{ \App\Models\Product::rupiah($shift->opening_cash) }}</strong>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="kasir-stat">
                            <span>+ Penjualan tunai</span>
                            <strong class="sm">{{ \App\Models\Product::rupiah($summary['cash_sales']) }}</strong>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="kasir-stat">
                            <span>&minus; Pengeluaran dari laci</span>
                            <strong class="sm" style="color:#dd2222">{{ \App\Models\Product::rupiah($summary['cash_expenses']) }}</strong>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="kasir-stat">
                            <span>= Kas seharusnya di laci</span>
                            <strong class="sm">{{ \App\Models\Product::rupiah($summary['expected']) }}</strong>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-6">
                        <h4 class="admin__title">Penjualan shift ini ({{ $summary['trx'] }} transaksi)</h4>
                        <table class="admin-table">
                            <thead>
                                <tr><th style="text-align:left">Metode</th><th class="num">Transaksi</th><th class="num">Total</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($summary['by_method'] as $method => $row)
                                    <tr>
                                        <td>{{ \App\Models\Sale::METHODS[$method] ?? $method }}</td>
                                        <td class="num">{{ $row->trx }}</td>
                                        <td class="num">{{ \App\Models\Product::rupiah((int) $row->revenue) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="empty">Belum ada penjualan di shift ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <p style="margin-top:12px;font-size:14px;color:#6f6f6f">
                            Hanya penjualan <b>tunai</b> yang menambah uang di laci. QRIS dan transfer tidak dihitung.
                        </p>
                    </div>

                    <div class="col-lg-6">
                        <div class="admin-form-box">
                            <h6>Tutup shift</h6>
                            <div class="alert alert-warning" style="font-size:14px">
                                Ada uang keluar yang belum dicatat?
                                <a href="{{ route('expense.index') }}" class="alert-link">Catat pengeluaran dulu</a>
                                sebelum menghitung uang di laci.
                            </div>

                            <form method="POST" action="{{ route('kasir.shift.close') }}" id="close-form" data-expected="{{ $summary['expected'] }}" novalidate>
                                @csrf
                                <div class="checkout__input">
                                    <p>Uang fisik di laci sekarang (Rp)<span>*</span></p>
                                    <input type="text" id="closing-display" inputmode="numeric" autocomplete="off" style="color:#1c1c1c" placeholder="Hitung uang di laci">
                                    <input type="hidden" name="closing_cash" id="closing-cash">
                                </div>

                                <p id="diff-box" style="display:none;font-size:15px;margin:-4px 0 14px"></p>

                                <div class="checkout__input">
                                    <p>Catatan (opsional)</p>
                                    <input type="text" name="note" maxlength="200" style="color:#1c1c1c" placeholder="Contoh: kembalian kurang, lupa catat parkir">
                                </div>

                                <button type="submit" class="site-btn" style="width:100%" id="btn-close">TUTUP SHIFT</button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                {{-- ================= BELUM ADA SHIFT ================= --}}
                <div class="row justify-content-center">
                    <div class="col-lg-5 col-md-8">
                        <div class="checkout__form">
                            <h4>Buka Shift</h4>
                            <p style="color:#6f6f6f">Hitung uang yang ada di laci sekarang. Transaksi baru bisa disimpan setelah shift dibuka.</p>

                            <form method="POST" action="{{ route('kasir.shift.open') }}" id="open-form" novalidate>
                                @csrf
                                <div class="checkout__input">
                                    <p>Uang awal di laci (Rp)<span>*</span></p>
                                    <input type="text" id="opening-display" inputmode="numeric" autocomplete="off" style="color:#1c1c1c"
                                           value="{{ $suggestedOpening > 0 ? number_format($suggestedOpening, 0, ',', '.') : '' }}" placeholder="0">
                                    <input type="hidden" name="opening_cash" id="opening-cash" value="{{ $suggestedOpening }}">
                                    @if ($suggestedOpening > 0)
                                        <span class="admin-hint">Terisi otomatis dari uang akhir shift sebelumnya. Ubah kalau hitungan fisik berbeda.</span>
                                    @endif
                                </div>

                                <div class="checkout__input">
                                    <p>Catatan (opsional)</p>
                                    <input type="text" name="note" maxlength="200" style="color:#1c1c1c" placeholder="Opsional">
                                </div>

                                <button type="submit" class="site-btn" style="width:100%">BUKA SHIFT</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ================= SHIFT TERAKHIR ================= --}}
            @if ($recent->isNotEmpty())
                <h4 class="admin__title" style="margin-top:40px">Shift terakhir ditutup</h4>
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align:left">Kasir</th>
                                <th>Dibuka</th>
                                <th>Ditutup</th>
                                <th style="text-align:right">Kas seharusnya</th>
                                <th style="text-align:right">Kas fisik</th>
                                <th>Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recent as $row)
                                @php($diff = (int) $row->difference)
                                <tr>
                                    <td style="text-align:left">{{ $row->cashier->name ?? '-' }}</td>
                                    <td>{{ $row->local_opened_at->format('d/m H:i') }}</td>
                                    <td>{{ $row->local_closed_at?->format('d/m H:i') }}</td>
                                    <td style="text-align:right">{{ \App\Models\Product::rupiah((int) $row->expected_cash) }}</td>
                                    <td style="text-align:right">{{ \App\Models\Product::rupiah((int) $row->closing_cash) }}</td>
                                    <td>
                                        @if ($diff === 0)
                                            <span class="stock-badge">Pas</span>
                                        @elseif ($diff > 0)
                                            <span class="stock-badge low">Lebih {{ \App\Models\Product::rupiah($diff) }}</span>
                                        @else
                                            <span class="stock-badge out">Kurang {{ \App\Models\Product::rupiah(abs($diff)) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function () {
            'use strict';

            function digits(s) { return String(s || '').replace(/\D/g, ''); }
            function thousands(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function rupiah(n) { return 'Rp' + thousands(Math.abs(Math.round(n))); }

            // Input uang berformat 1.234.000, nilai murninya disimpan di input tersembunyi
            function bindMoney(displaySel, hiddenSel, onChange) {
                $(displaySel).on('input', function () {
                    var d = digits($(this).val());
                    var n = d ? parseInt(d, 10) : 0;
                    $(this).val(d ? thousands(n) : '');
                    $(hiddenSel).val(d ? n : '');
                    if (onChange) { onChange(d === '' ? null : n); }
                });
            }

            bindMoney('#opening-display', '#opening-cash');

            // Selisih langsung terlihat saat kasir menghitung uang di laci
            var expected = parseInt($('#close-form').attr('data-expected'), 10) || 0;

            bindMoney('#closing-display', '#closing-cash', function (counted) {
                var $box = $('#diff-box');
                if (counted === null) { $box.hide(); return; }

                var diff = counted - expected;
                if (diff === 0) {
                    $box.css('color', '#7fad39').text('Pas. Tidak ada selisih.').show();
                } else if (diff > 0) {
                    $box.css('color', '#f0a30a').text('Lebih ' + rupiah(diff) + ' dari catatan.').show();
                } else {
                    $box.css('color', '#dd2222').text('Kurang ' + rupiah(diff) + ' dari catatan. Cek lagi: ada pengeluaran yang belum dicatat?').show();
                }
            });

            $('#close-form').on('submit', function (e) {
                if ($('#closing-cash').val() === '') {
                    e.preventDefault();
                    $('#closing-display').trigger('focus');
                    return;
                }
                if (!window.confirm('Tutup shift sekarang? Shift yang sudah ditutup tidak bisa dibuka lagi.')) {
                    e.preventDefault();
                    return;
                }
                $('#btn-close').prop('disabled', true).text('MEMPROSES...');
            });
        });
    </script>
@endpush
