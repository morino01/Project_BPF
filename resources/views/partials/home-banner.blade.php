<div class="banner">
    <div class="container">
        <div class="row">
            <div class="col-md-6 mb-3">
                <a class="banner__pic" href="{{ route('shop.index', ['category' => 'alat-tulis']) }}">
                    <img src="{{ asset('img/banner/banner-1.jpg').'?v=3' }}" alt="">
                    <div class="banner__copy">
                        <h3>Alat Tulis</h3>
                        <p>Pulpen, pensil &amp; penghapus</p>
                        <span class="primary-btn">Shop Now</span>
                    </div>
                </a>
            </div>
            <div class="col-md-6 mb-3">
                <a class="banner__pic" href="{{ route('shop.index', ['category' => 'buku']) }}">
                    <img src="{{ asset('img/banner/banner-2.jpg').'?v=3' }}" alt="">
                    <div class="banner__copy">
                        <h3>Koleksi Buku</h3>
                        <p>Untuk kantor &amp; sekolah</p>
                        <span class="primary-btn">Shop Now</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
