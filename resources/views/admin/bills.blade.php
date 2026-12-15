@extends('layouts.admin')

@section('title', 'Tagihan Supplier | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Tagihan Supplier',
        'parent'  => ['url' => route('admin.dashboard'), 'label' => 'Dashboard'],
        'current' => 'Tagihan',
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

            <div class="row">

                {{-- ================= FORM TAMBAH ================= --}}
                <div class="col-lg-4">
                    <div class="checkout__form">
                        <h4>Tambah Tagihan</h4>
                        <form method="POST" action="{{ route('admin.bills.store') }}" novalidate>
                            @csrf

                            <div class="checkout__input">
                                <p>Nama supplier<span>*</span></p>
                                <input type="text" name="supplier_name" value="{{ old('supplier_name') }}" style="color:#1c1c1c"
                                       maxlength="100" required placeholder="Contoh: CV Sinar Kertas">
                            </div>

                            <div class="checkout__input">
                                <p>Nomor faktur</p>
                                <input type="text" name="invoice_number" value="{{ old('invoice_number') }}" style="color:#1c1c1c"
                                       maxlength="50" placeholder="Opsional">
                            </div>

                            <div class="checkout__input">
                                <p>Nominal (Rp)<span>*</span></p>
                                <input type="number" name="amount" value="{{ old('amount') }}" style="color:#1c1c1c"
                                       min="1" step="1" required placeholder="2500000">
                            </div>

                            <div class="checkout__input">
                                <p>Jatuh tempo<span>*</span></p>
                                <input type="date" name="due_date" value="{{ old('due_date') }}" style="color:#1c1c1c" required>
                            </div>

                            <div class="checkout__input">
                                <p>Catatan</p>
                                <input type="text" name="note" value="{{ old('note') }}" style="color:#1c1c1c"
                                       maxlength="200" placeholder="Opsional">
                            </div>

                            <button type="submit" class="site-btn" style="width:100%">SIMPAN TAGIHAN</button>
                        </form>
                    </div>
                </div>

                {{-- ================= DAFTAR ================= --}}
                <div class="col-lg-8">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="kasir-stat">
                                <span>Belum dibayar</span>
                                <strong>{{ $unpaidCount }} tagihan</strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="kasir-stat">
                                <span>Total yang harus dibayar</span>
                                <strong>{{ \App\Models\Product::rupiah($unpaidTotal) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="stock-filter">
                        <a href="{{ route('admin.bills') }}" @class(['active' => $status === 'unpaid'])>Belum lunas</a>
                        <a href="{{ route('admin.bills', ['status' => 'paid']) }}" @class(['active' => $status === 'paid'])>Lunas</a>
                        <a href="{{ route('admin.bills', ['status' => 'all']) }}" @class(['active' => $status === 'all'])>Semua</a>
                    </div>

                    @if ($bills->isEmpty())
                        <div class="text-center py-4" style="color:#6f6f6f">Tidak ada tagihan.</div>
                    @else
                        <div class="shoping__cart__table kasir-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="text-align:left">Supplier</th>
                                        <th>Jatuh tempo</th>
                                        <th style="text-align:right">Nominal</th>
                                        <th style="text-align:right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($bills as $bill)
                                        @php($due = $bill->due_status)
                                        <tr>
                                            <td style="text-align:left">
                                                {{ $bill->supplier_name }}
                                                @if ($bill->invoice_number)
                                                    <small class="d-block" style="color:#6f6f6f">Faktur {{ $bill->invoice_number }}</small>
                                                @endif
                                                @if ($bill->note)
                                                    <small class="d-block" style="color:#6f6f6f">{{ $bill->note }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                {{ $bill->due_date->format('d/m/Y') }}
                                                <small class="d-block">
                                                    <span @class(['stock-badge', 'out' => $due['level'] === 'late', 'low' => $due['level'] === 'soon', 'off' => $due['level'] === 'paid'])>{{ $due['label'] }}</span>
                                                </small>
                                                @if ($bill->status === 'paid' && $bill->paid_at)
                                                    <small class="d-block" style="color:#6f6f6f">dibayar {{ $bill->paid_at->copy()->timezone(\App\Models\Sale::TIMEZONE)->format('d/m/Y') }}</small>
                                                @endif
                                            </td>
                                            <td class="total" style="text-align:right">{{ $bill->formatted_amount }}</td>
                                            <td style="text-align:right;white-space:nowrap">
                                                @if ($bill->status === 'unpaid')
                                                    <button type="button" class="stock-btn" data-toggle="modal" data-target="#pay-modal"
                                                            data-id="{{ $bill->id }}" data-name="{{ $bill->supplier_name }}"
                                                            data-amount="{{ $bill->formatted_amount }}">BAYAR</button>
                                                    <form method="POST" action="{{ route('admin.bills.destroy', $bill->id) }}" style="display:inline"
                                                          onsubmit="return confirm('Hapus tagihan ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="admin-linkbtn danger" style="margin-left:6px">Hapus</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{ $bills->links('vendor.pagination.ogani') }}
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ================= POPUP BAYAR ================= --}}
    <div class="modal fade" id="pay-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form method="POST" id="pay-form" action="#" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Bayar tagihan</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p><strong id="pay-name"></strong><br>Nominal: <strong id="pay-amount"></strong></p>

                    <div class="checkout__input" style="margin-bottom:0">
                        <p>Dibayar dari</p>
                        <div class="kasir-methods" style="margin-bottom:6px">
                            @foreach ($sources as $code => $label)
                                <label>
                                    <input type="radio" name="source" value="{{ $code }}" @checked($code === 'other')>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <span class="admin-hint">
                            Kas laci hanya bisa dipilih saat ada shift berjalan
                            ({{ $openShift ? 'sekarang ada' : 'sekarang belum ada' }}).
                            Pembayaran otomatis dicatat sebagai pengeluaran.
                        </span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="stock-btn gray" data-dismiss="modal" style="padding:12px 22px">BATAL</button>
                    <button type="submit" class="site-btn">TANDAI LUNAS</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            'use strict';

            var base = @json(url('/admin/tagihan'));

            $('#pay-modal').on('show.bs.modal', function (e) {
                var $btn = $(e.relatedTarget);
                $('#pay-form')[0].reset();
                $('#pay-form').attr('action', base + '/' + $btn.attr('data-id') + '/bayar');
                $('#pay-name').text($btn.attr('data-name'));
                $('#pay-amount').text($btn.attr('data-amount'));
            });
        });
    </script>
@endpush
