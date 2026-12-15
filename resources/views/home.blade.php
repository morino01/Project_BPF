@extends('layouts.app')

@section('title', config('shop.name').' | Beranda')

@section('content')
    <x-hero />

    {{-- Categories carousel --}}
    <section class="categories">
        <div class="container">
            <div class="row">
                <div class="categories__slider owl-carousel">
                    @foreach ($carouselCategories as $category)
                        <div class="col-lg-3">
                            <div class="categories__item set-bg" data-setbg="{{ $category->image_url }}">
                                <h5><a href="{{ route('shop.index', ['category' => $category->slug]) }}">{{ $category->name }}</a></h5>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Featured products --}}
    <section class="featured spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="section-title">
                        <h2>Featured Product</h2>
                    </div>
                    <div class="featured__controls">
                        <ul>
                            <li class="active" data-filter="*">All</li>
                            @foreach ($featuredCategories as $category)
                                <li data-filter=".{{ $category->slug }}">{{ $category->name }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
            <div class="row featured__filter">
                @foreach ($featured as $product)
                    <div class="col-lg-3 col-md-4 col-sm-6 mix {{ $product->categories->pluck('slug')->implode(' ') }}">
                        <div class="featured__item">
                            <div class="featured__item__pic set-bg" data-setbg="{{ $product->image_url }}">
                                <ul class="featured__item__pic__hover">
                                    <li><a href="#" class="js-post" data-url="{{ route('cart.add', $product) }}"><i class="fa fa-shopping-cart"></i></a></li>
                                </ul>
                            </div>
                            <div class="featured__item__text">
                                <h6><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h6>
                                @if ($product->has_pack)
                                    <x-unit-picker :product="$product" />
                                @else
                                    <h5>{{ $product->formatted_price }}</h5>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('partials.home-banner')

    {{-- New product --}}
    <section class="spad" style="padding-top:60px">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="section-title">
                        <h2>New Product</h2>
                    </div>
                </div>
            </div>
            <div class="row">
                @foreach ($latest as $product)
                    <x-product-card :product="$product" col="col-lg-3 col-md-4 col-sm-6" />
                @endforeach
            </div>
            <div class="text-center" style="margin-top:10px">
                <a href="{{ route('shop.index') }}" class="primary-btn">LIHAT SEMUA PRODUK</a>
            </div>
        </div>
    </section>

@endsection
