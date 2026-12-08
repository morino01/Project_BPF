@extends('layouts.app')

@section('title', ($currentCategory?->name ?? 'Shop').' | Ogani')

@section('content')
    <x-hero :normal="true" />

    @include('partials.breadcrumb', [
        'title'   => 'Ogani Shop',
        'current' => $currentCategory?->name ?? 'Shop',
    ])

    <section class="product spad">
        <div class="container">
            <div class="row">

                {{-- ================= SIDEBAR ================= --}}
                <div class="col-lg-3 col-md-5">
                    <div class="sidebar">
                        <div class="sidebar__item">
                            <h4>Department</h4>
                            <ul>
                                <li><a href="{{ route('shop.index') }}" @class(['active' => ! $currentCategory])>All</a></li>
                                @foreach ($categories as $category)
                                    <li>
                                        <a href="{{ route('shop.index', ['category' => $category->slug]) }}"
                                           @class(['active' => $currentCategory?->is($category)])>{{ $category->name }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="sidebar__item">
                            <h4>Price</h4>
                            <form method="GET" action="{{ route('shop.index') }}">
                                @foreach ($persist->except(['min_price', 'max_price']) as $key => $value)
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endforeach

                                <div class="price-range-wrap">
                                    <div class="price-range ui-slider ui-corner-all ui-slider-horizontal ui-widget ui-widget-content"
                                         data-min="{{ $priceMin }}" data-max="{{ $priceMax }}"
                                         data-current-min="{{ $minPrice }}" data-current-max="{{ $maxPrice }}"
                                         data-step="1000">
                                        <div class="ui-slider-range ui-corner-all ui-widget-header"></div>
                                        <span tabindex="0" class="ui-slider-handle ui-corner-all ui-state-default"></span>
                                        <span tabindex="0" class="ui-slider-handle ui-corner-all ui-state-default"></span>
                                    </div>
                                    <div class="range-slider">
                                        <div class="price-input">
                                            <input type="text" id="minamount" readonly>
                                            <input type="text" id="maxamount" readonly>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="min_price" id="min_price">
                                <input type="hidden" name="max_price" id="max_price">
                                <button type="submit" class="site-btn">FILTER</button>
                            </form>
                        </div>

                        <div class="sidebar__item">
                            <x-latest-product-slider title="Latest Products" :products="$latestProducts" />
                        </div>
                    </div>
                </div>

                {{-- ================= CONTENT ================= --}}
                <div class="col-lg-9 col-md-7">

                    @if ($saleProducts->isNotEmpty())
                        <div class="product__discount">
                            <div class="section-title product__discount__title">
                                <h2>Sale Off</h2>
                            </div>
                            <div class="row">
                                <div class="product__discount__slider owl-carousel">
                                    @foreach ($saleProducts as $product)
                                        <div class="col-lg-4">
                                            <div class="product__discount__item">
                                                <div class="product__discount__item__pic set-bg" data-setbg="{{ $product->image_url }}">
                                                    <div class="product__discount__percent">-{{ $product->discount_percent }}%</div>
                                                    <ul class="product__item__pic__hover">
                                                        <li><a href="#"><i class="fa fa-heart"></i></a></li>
                                                        <li><a href="#"><i class="fa fa-retweet"></i></a></li>
                                                        <li><a href="#" class="js-post" data-url="{{ route('cart.add', $product) }}"><i class="fa fa-shopping-cart"></i></a></li>
                                                    </ul>
                                                </div>
                                                <div class="product__discount__item__text">
                                                    <span>{{ $product->categories->first()?->name }}</span>
                                                    <h5><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h5>
                                                    @if ($product->has_pack)
                                                        <x-unit-picker :product="$product" />
                                                    @else
                                                        <div class="product__item__price">
                                                            {{ $product->formatted_price }}
                                                            <span>{{ $product->formatted_original_price }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="filter__item">
                        <div class="row">
                            <div class="col-lg-4 col-md-5">
                                <form method="GET" action="{{ route('shop.index') }}" id="sort-form">
                                    @foreach ($persist->except('sort') as $key => $value)
                                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                    @endforeach
                                    <div class="filter__sort">
                                        <span>Sort By</span>
                                        <select name="sort" id="sort">
                                            @foreach ($sortOptions as $value => $label)
                                                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </form>
                            </div>
                            <div class="col-lg-4 col-md-4">
                                <div class="filter__found">
                                    <h6><span>{{ $products->total() }}</span> Products found</h6>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-3">
                                <div class="filter__option">
                                    <span class="icon_grid-2x2"></span>
                                    <span class="icon_ul"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        @forelse ($products as $product)
                            <x-product-card :product="$product" />
                        @empty
                            <div class="col-12 text-center py-5">
                                <p>No products found.</p>
                                <a href="{{ route('shop.index') }}" class="primary-btn">RESET FILTER</a>
                            </div>
                        @endforelse
                    </div>

                    {{ $products->links('vendor.pagination.ogani') }}
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // main.js mengubah <select> jadi nice-select; event "change" tetap terpicu di select aslinya
        $('#sort').on('change', function () {
            $('#sort-form').submit();
        });
    </script>
@endpush
