@extends($layout)

@section('title', 'Riwayat Stok | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Riwayat Stok',
        'parent'  => $parent,
        'current' => 'Riwayat stok',
    ])

    <section class="admin" style="padding-top:50px">
        <div class="container">
            <div class="admin__title">
                Perubahan stok manual
                <a href="{{ route('stock.index') }}">&larr; Kembali ke stok</a>
            </div>

            {{-- Barang terbuang 30 hari terakhir, per alasan (hasil dari pengurangan stok manual) --}}
            <div class="row">
                @foreach (\App\Models\StockMovement::REASONS as $code => $label)
                    <div class="col-lg-3 col-md-6">
                        <div class="kasir-stat">
                            <span>{{ $label }} (30 hari)</span>
                            <strong class="sm">{{ number_format((int) ($wasted->get($code)->pcs ?? 0), 0, ',', '.') }} pcs</strong>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($movements->isEmpty())
                <div class="text-center py-5">
                    <h4>Belum ada perubahan stok.</h4>
                </div>
            @else
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align:left">Waktu</th>
                                <th style="text-align:left">Produk</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Stok</th>
                                <th>Oleh</th>
                                <th style="text-align:left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($movements as $movement)
                                <tr>
                                    <td style="text-align:left">{{ $movement->local_time->format('d/m/Y H:i') }}</td>
                                    <td style="text-align:left">{{ $movement->product->name ?? '-' }}</td>
                                    <td>
                                        <span @class(['stock-badge', 'out' => $movement->type === 'out', 'initial' => $movement->type === 'initial'])>{{ $movement->type_label }}</span>
                                    </td>
                                    <td class="total">{{ $movement->type === 'out' ? '-' : '+' }}{{ number_format($movement->quantity, 0, ',', '.') }}</td>
                                    <td>{{ $movement->stock_before }} &rarr; {{ $movement->stock_after }}</td>
                                    <td>{{ $movement->user->name ?? '-' }}</td>
                                    <td style="text-align:left">
                                        @if ($movement->reason_label)<b>{{ $movement->reason_label }}</b>@if ($movement->note) &middot; @endif @endif{{ $movement->note ?: ($movement->reason_label ? '' : '-') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $movements->links('vendor.pagination.ogani') }}
            @endif
        </div>
    </section>
@endsection
