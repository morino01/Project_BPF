@extends('layouts.admin')

@section('title', 'Kelola Kasir | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Kelola Kasir',
        'parent'  => ['url' => route('admin.dashboard'), 'label' => 'Dashboard'],
        'current' => 'Kasir',
    ])

    <section class="admin" style="padding-top:50px">
        <div class="container">
            <div class="row">

                {{-- ================= FORM TAMBAH KASIR ================= --}}
                <div class="col-lg-4">
                    <div class="checkout__form">
                        <h4>Tambah Kasir</h4>

                        <form method="POST" action="{{ route('admin.cashiers.store') }}" novalidate>
                            @csrf

                            <div class="checkout__input">
                                <p>Nama<span>*</span></p>
                                <input type="text" name="name" value="{{ old('name') }}" style="color:#1c1c1c"
                                       required autocomplete="off" placeholder="Nama lengkap">
                                @error('name')
                                    <small class="text-danger d-block mt-2">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="checkout__input">
                                <p>Email<span>*</span></p>
                                <input type="email" name="email" value="{{ old('email') }}" style="color:#1c1c1c"
                                       required autocomplete="off" placeholder="nama@email.com">
                                @error('email')
                                    <small class="text-danger d-block mt-2">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="checkout__input">
                                <p>Password<span>*</span></p>
                                <input type="password" name="password" style="color:#1c1c1c"
                                       required autocomplete="new-password" placeholder="Minimal 8 karakter">
                                @error('password')
                                    <small class="text-danger d-block mt-2">{{ $message }}</small>
                                @enderror
                            </div>

                            <div class="checkout__input">
                                <p>Ulangi password<span>*</span></p>
                                <input type="password" name="password_confirmation" style="color:#1c1c1c"
                                       required autocomplete="new-password" placeholder="Ketik ulang password">
                            </div>

                            <button type="submit" class="site-btn" style="width:100%">BUAT AKUN KASIR</button>
                        </form>
                    </div>
                </div>

                {{-- ================= DAFTAR KASIR ================= --}}
                <div class="col-lg-8">
                    <h4 class="admin__title">Daftar kasir ({{ $cashiers->count() }})</h4>

                    @if ($cashiers->isEmpty())
                        <p class="text-center py-4">Belum ada akun kasir.</p>
                    @else
                        <div class="shoping__cart__table kasir-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="text-align:left">Nama</th>
                                        <th style="text-align:left">Email</th>
                                        <th>Dibuat</th>
                                        <th>Transaksi</th>
                                        <th style="text-align:right">Omzet</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cashiers as $cashier)
                                        @php($stat = $stats->get($cashier->id))
                                        <tr>
                                            <td style="text-align:left">{{ $cashier->name }}</td>
                                            <td style="text-align:left">{{ $cashier->email }}</td>
                                            <td>{{ $cashier->created_at?->timezone(\App\Models\Sale::TIMEZONE)->format('d/m/Y') }}</td>
                                            <td>{{ $stat ? $stat->trx : 0 }}</td>
                                            <td class="total" style="text-align:right">{{ \App\Models\Product::rupiah($stat ? (int) $stat->revenue : 0) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </section>
@endsection
