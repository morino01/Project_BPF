<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Kasir | '.config('shop.name'))</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;300;400;600;900&display=swap" rel="stylesheet">

    <!-- Css Styles (sama dengan halaman pelanggan) -->
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/font-awesome.min.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/elegant-icons.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/nice-select.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/jquery-ui.min.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/owl.carousel.min.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/slicknav.min.css') }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}" type="text/css">
    <!-- Tambahan khusus kasir -->
    <link rel="stylesheet" href="{{ asset('css/kasir.css') }}?v={{ @filemtime(public_path('css/kasir.css')) }}" type="text/css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}" type="text/css">
</head>

<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Header Section Begin -->
    <header class="header">
        <div class="header__top">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6 col-md-6">
                        <div class="header__top__left">
                            <ul>
                                <li><i class="fa fa-user"></i> {{ auth()->user()->name }} (Kasir)</li>
                                <li>{{ now(\App\Models\Sale::TIMEZONE)->format('d/m/Y') }}</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-6">
                        <div class="header__top__right">
                            <div class="header__top__right__auth">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="kasir-logout"><i class="fa fa-sign-out"></i> Logout</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-3 col-md-4">
                    <div class="header__logo">
                        <a href="{{ route('kasir.index') }}"><img src="{{ asset('img/logo.png').'?v=2' }}" height="50" alt="{{ config('shop.name') }}"></a>
                    </div>
                </div>
                <div class="col-lg-9 col-md-8">
                    <nav class="kasir-nav kasir-nav--tight">
                        <ul>
                            <li class="{{ request()->routeIs('kasir.index') ? 'active' : '' }}"><a href="{{ route('kasir.index') }}">Kasir</a></li>
                            @php($pendingOrders = \App\Models\Order::where('status', 'pending')->count())
                            <li class="{{ request()->routeIs('kasir.orders*') ? 'active' : '' }}">
                                <a href="{{ route('kasir.orders') }}">Pesanan <span class="order-badge" id="order-badge" style="{{ $pendingOrders > 0 ? '' : 'display:none' }}">{{ $pendingOrders }}</span></a>
                            </li>
                            <li class="{{ request()->routeIs('stock.*') ? 'active' : '' }}"><a href="{{ route('stock.index') }}">Stok</a></li>
                            <li class="{{ request()->routeIs('expense.*') ? 'active' : '' }}"><a href="{{ route('expense.index') }}">Pengeluaran</a></li>
                            <li class="{{ request()->routeIs('kasir.shift*') ? 'active' : '' }}"><a href="{{ route('kasir.shift') }}">Shift</a></li>
                            <li class="{{ request()->routeIs('kasir.history', 'kasir.receipt') ? 'active' : '' }}"><a href="{{ route('kasir.history') }}">Riwayat</a></li>
                            <li><a href="{{ route('home') }}" target="_blank" rel="noopener">Lihat Toko</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </header>
    <!-- Header Section End -->

    @if (session('success') || session('error'))
        <div class="container mt-3">
            <div class="alert alert-{{ session('success') ? 'success' : 'danger' }} alert-dismissible fade show kasir-noprint" role="alert">
                {{ session('success') ?? session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        </div>
    @endif

    @yield('content')

    <footer class="kasir-footer">
        {{ config('shop.name') }} &mdash; Sistem Kasir
    </footer>

    <!-- Js Plugins (sama dengan halaman pelanggan; main.js butuh semuanya) -->
    <script src="{{ asset('js/jquery-3.3.1.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('js/jquery.nice-select.min.js') }}"></script>
    <script src="{{ asset('js/jquery-ui.min.js') }}"></script>
    <script src="{{ asset('js/jquery.slicknav.js') }}"></script>
    <script src="{{ asset('js/mixitup.min.js') }}"></script>
    <script src="{{ asset('js/owl.carousel.min.js') }}"></script>
    <script src="{{ asset('js/main.js') }}"></script>

    <script>
        // Cek pesanan online baru tiap 20 detik: perbarui lencana di menu & pemberitahuan di halaman kasir
        (function () {
            var url = @json(route('kasir.orders.count'));

            setInterval(function () {
                $.getJSON(url).done(function (res) {
                    var n = parseInt(res.count, 10) || 0;
                    $('#order-badge').text(n).toggle(n > 0);
                    $('#order-alert').toggle(n > 0).find('b').text(n);
                });
            }, 20000);
        })();
    </script>

    @stack('scripts')
</body>

</html>
