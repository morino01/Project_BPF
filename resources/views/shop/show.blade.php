@extends('layouts.app')

@section('title', $product->name.' | '.config('shop.name'))

@section('content')
    <x-hero :normal="true" />

    @php($firstCategory = $product->categories->first())

    @include('partials.breadcrumb', [
        'title'   => $product->name,
        'current' => $product->name,
        'parent'  => $firstCategory
            ? ['label' => $firstCategory->name, 'url' => route('shop.index', ['category' => $firstCategory->slug])]
            : ['label' => 'Shop', 'url' => route('shop.index')],
    ])

    <section class="product-details spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-6 col-md-6">
                    <div class="product__details__pic">
                        <div class="product__details__pic__item">
                            <img class="product__details__pic__item--large" src="{{ $product->image_url }}" alt="{{ $product->name }}">
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 col-md-6">
                    <div class="product__details__text">
                        <h3>{{ $product->name }}</h3>

                        <div class="product__details__price">
                            {{ $product->formatted_price }}
                            @if ($product->has_discount)
                                <del>{{ $product->formatted_original_price }}</del>
                            @endif
                        </div>

                        <p>{!! nl2br(e(\Illuminate\Support\Str::limit($product->description, 220))) !!}</p>

                        <form method="POST" action="{{ route('cart.add', $product) }}">
                            @csrf
                            <x-unit-picker :product="$product" :field="true" />
                            <div class="product__details__quantity">
                                <div class="quantity">
                                    <div class="pro-qty">
                                        <input type="text" name="quantity" value="1">
                                    </div>
                                </div>
                            </div>
                            @if ($product->stock > 0)
                                <button type="submit" class="primary-btn">ADD TO CART</button>
                            @else
                                <button type="button" class="primary-btn" disabled>OUT OF STOCK</button>
                            @endif
                        </form>

                        <ul>
                            @if (config('shop.show_shelf_to_customers') && $product->shelf_location)
                                <li><b>Lokasi rak</b> <span>{{ $product->shelf_location }}</span></li>
                            @endif
                            <li><b>Availability</b> <span>{{ $product->stock > 0 ? 'In Stock ('.$product->stock.' pcs)' : 'Out of Stock' }}</span></li>
                            <li><b>Category</b>
                                <span>{{ $product->categories->pluck('name')->implode(', ') ?: '-' }}</span>
                            </li>
                            <li><b>Unit</b> <span>Pcs{{ $product->has_pack ? ' / Pack (isi '.$product->pack_size.' pcs)' : '' }}</span></li>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-12">
                    <div class="product__details__tab">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#tabs-1" role="tab" aria-selected="true">Description</a>
                            </li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane active" id="tabs-1" role="tabpanel">
                                <div class="product__details__tab__desc">
                                    <h6>Products Information</h6>
                                    <p>{!! nl2br(e($product->description)) !!}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="related-product">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="section-title related__product__title">
                            <h2>Related Product</h2>
                        </div>
                    </div>
                </div>
                <div class="row">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" col="col-lg-3 col-md-4 col-sm-6" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
