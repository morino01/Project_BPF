@extends('layouts.kasir')

@section('title', 'Pesanan Masuk | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Pesanan Masuk',
        'parent'  => ['url' => route('kasir.index'), 'label' => 'Kasir'],
        'current' => 'Pesanan',
    ])

    <section class="kasir" style="padding-top:50px">
        <div class="container">

            {{-- ================= MENUNGGU ================= --}}
            <h4 class="kasir__title">Menunggu diproses ({{ $pending->count() }})</h4>

            @if ($pending->isEmpty())
                <div class="text-center py-4" style="color:#6f6f6f">
                    Belum ada pesanan baru. Halaman ini menyegarkan diri otomatis.
                </div>
            @else
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align:left">Pesanan</th>
                                <th style="text-align:left">Pelanggan</th>
                                <th style="text-align:left">Barang</th>
                                <th style="text-align:right">Total</th>
                                <th style="text-align:right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pending as $order)
                                <tr>
                                    <td style="text-align:left">
                                        <b>{{ $order->order_number }}</b>
                                        <small class="d-block" style="color:#6f6f6f">{{ $order->local_time->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td style="text-align:left">
                                        {{ $order->customer_name }}
                                        @if ($order->customer_phone)
                                            <small class="d-block" style="color:#6f6f6f">{{ $order->customer_phone }}</small>
                                        @endif
                                        @if ($order->note)
                                            <small class="d-block" style="color:#dd2222">&ldquo;{{ $order->note }}&rdquo;</small>
                                        @endif
                                    </td>
                                    <td style="text-align:left;font-size:14px">{{ $order->items_summary }}</td>
                                    <td class="total" style="text-align:right">{{ $order->formatted_total }}</td>
                                    <td style="text-align:right;white-space:nowrap">
                                        <a href="{{ route('kasir.index', ['order' => $order->id]) }}" class="stock-btn">PROSES</a>
                                        <form method="POST" action="{{ route('kasir.orders.cancel', $order->id) }}" style="display:inline"
                                              onsubmit="return confirm('Batalkan pesanan {{ $order->order_number }}?')">
                                            @csrf
                                            <button type="submit" class="admin-linkbtn danger" style="margin-left:6px">Batalkan</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- ================= RIWAYAT ================= --}}
            @if ($recent->isNotEmpty())
                <h4 class="kasir__title" style="margin-top:40px">Pesanan terakhir diproses</h4>
                <div class="shoping__cart__table kasir-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="text-align:left">Pesanan</th>
                                <th style="text-align:left">Pelanggan</th>
                                <th>Status</th>
                                <th>Diproses oleh</th>
                                <th style="text-align:right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recent as $order)
                                <tr>
                                    <td style="text-align:left">
                                        @if ($order->status === 'completed' && $order->sale_id)
                                            <a href="{{ route('kasir.receipt', $order->sale_id) }}">{{ $order->order_number }}</a>
                                        @else
                                            {{ $order->order_number }}
                                        @endif
                                    </td>
                                    <td style="text-align:left">{{ $order->customer_name }}</td>
                                    <td><span @class(['stock-badge', 'off' => $order->status === 'cancelled'])>{{ $order->status_label }}</span></td>
                                    <td>{{ $order->handler->name ?? '-' }}</td>
                                    <td class="total" style="text-align:right">{{ $order->formatted_total }}</td>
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
        // Segarkan daftar tiap 20 detik supaya pesanan baru langsung terlihat (halaman ini tidak punya isian yang bisa hilang)
        setTimeout(function () { window.location.reload(); }, 20000);
    </script>
@endpush
