<section class="hero {{ $normal ? 'hero-normal' : '' }}">
    <div class="container">
        <div class="row">
            <div class="col-lg-3">
                <div class="hero__categories">
                    <div class="hero__categories__all">
                        <i class="fa fa-bars"></i>
                        <span>All departments</span>
                    </div>
                    <ul>
                        @foreach ($categories as $category)
                            <li><a href="{{ route('shop.index', ['category' => $category->slug]) }}">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="col-lg-9">
                <div class="hero__search">
                    <div class="hero__search__form">
                        <form action="{{ route('shop.index') }}" method="GET">
                            <input type="text" name="q" value="{{ request('q') }}" placeholder="What do you need?">
                            <button type="submit" class="site-btn">SEARCH</button>
                        </form>
                    </div>
                </div>
                @unless ($normal)
                    <div class="hero__item set-bg" data-setbg="{{ asset('img/hero/banner.jpg').'?v=3' }}">
                        <div class="hero__text">
                            <span>ALAT TULIS KANTOR</span>
                            <h2>Kebutuhan Kantor <br />&amp; Sekolah Lengkap</h2>
                            <p>Free Pickup and Delivery Available</p>
                            <a href="{{ route('shop.index') }}" class="primary-btn">SHOP NOW</a>
                        </div>
                    </div>
                @endunless
            </div>
        </div>
    </div>
</section>
