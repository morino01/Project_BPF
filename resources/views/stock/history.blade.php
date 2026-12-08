@extends($layout)

@section('title', 'Riwayat Stok | Ogani')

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
                                    <td style="text-align:left">{{ $movement->note ?: '-' }}</td>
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
