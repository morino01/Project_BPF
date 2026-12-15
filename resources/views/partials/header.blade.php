@php($cartCount = \App\Support\Cart::count())
@php($cartTotal = \App\Models\Product::rupiah(\App\Support\Cart::total()))

    <!-- Humberger Begin -->
    <div class="humberger__menu__overlay"></div>
    <div class="humberger__menu__wrapper">
        <div class="humberger__menu__logo">
            <a href="{{ route('home') }}"><img src="{{ asset('img/logo.png').'?v=2' }}" height="50" alt=""></a>
        </div>
        <div class="humberger__menu__cart">
            <ul>
                <li><a href="{{ route('cart.index') }}"><i class="fa fa-shopping-bag"></i> <span>{{ $cartCount }}</span></a></li>
            </ul>
            <div class="header__cart__price">item: <span>{{ $cartTotal }}</span></div>
        </div>
        <div class="humberger__menu__widget">
            <div class="header__top__right__auth">
                <a href="{{ route('login') }}"><i class="fa fa-user"></i> Login</a>
            </div>
        </div>
        <nav class="humberger__menu__nav mobile-menu">
            <ul>
                <li class="{{ request()->routeIs('home') ? 'active' : '' }}"><a href="{{ route('home') }}">Home</a></li>
                <li class="{{ request()->routeIs('shop.*') ? 'active' : '' }}"><a href="{{ route('shop.index') }}">Shop</a></li>
                <li class="{{ request()->routeIs('cart.*') ? 'active' : '' }}"><a href="{{ route('cart.index') }}">Cart</a></li>
            </ul>
        </nav>
        <div id="mobile-menu-wrap"></div>
    </div>
    <!-- Humberger End -->

    <!-- Header Section Begin -->
    <header class="header">
        <div class="header__top">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div class="header__top__right" style="float:right">
                            <div class="header__top__right__auth">
                                <a href="{{ route('login') }}"><i class="fa fa-user"></i> Login</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="row">
                <div class="col-lg-3">
                    <div class="header__logo">
                        <a href="{{ route('home') }}"><img src="{{ asset('img/logo.png').'?v=2' }}" height="50" alt=""></a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <nav class="header__menu">
                        <ul>
                            <li class="{{ request()->routeIs('home') ? 'active' : '' }}"><a href="{{ route('home') }}">Home</a></li>
                            <li class="{{ request()->routeIs('shop.*') ? 'active' : '' }}"><a href="{{ route('shop.index') }}">Shop</a></li>
                            <li class="{{ request()->routeIs('cart.*') ? 'active' : '' }}"><a href="{{ route('cart.index') }}">Cart</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3">
                    <div class="header__cart">
                        <ul>
                            <li><a href="{{ route('cart.index') }}"><i class="fa fa-shopping-bag"></i> <span>{{ $cartCount }}</span></a></li>
                        </ul>
                        <div class="header__cart__price">item: <span>{{ $cartTotal }}</span></div>
                    </div>
                </div>
            </div>
            <div class="humberger__open">
                <i class="fa fa-bars"></i>
            </div>
        </div>
    </header>
    <!-- Header Section End -->
