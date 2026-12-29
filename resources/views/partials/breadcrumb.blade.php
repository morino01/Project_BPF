<section class="breadcrumb-section set-bg" data-setbg="{{ asset('img/breadcrumb.jpg').'?v=3' }}">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 text-center">
                <div class="breadcrumb__text">
                    <h2>{{ $title }}</h2>
                    <div class="breadcrumb__option">
                        <a href="{{ route('home') }}">Home</a>
                        @isset($parent)
                            <a href="{{ $parent['url'] }}">{{ $parent['label'] }}</a>
                        @endisset
                        <span>{{ $current }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
