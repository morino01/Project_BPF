@props(['product', 'col' => 'col-lg-4 col-md-6 col-sm-6'])

<div class="{{ $col }}">
    <div class="product__item">
        <div class="product__item__pic set-bg" data-setbg="{{ $product->image_url }}">
            <ul class="product__item__pic__hover">
                <li><a href="#"><i class="fa fa-heart"></i></a></li>
                <li><a href="#"><i class="fa fa-retweet"></i></a></li>
                <li><a href="#" class="js-post" data-url="{{ route('cart.add', $product) }}"><i class="fa fa-shopping-cart"></i></a></li>
            </ul>
        </div>
        <div class="product__item__text">
            <h6><a href="{{ route('shop.show', $product) }}">{{ $product->name }}</a></h6>
            @if ($product->has_pack)
                <x-unit-picker :product="$product" />
            @else
                <h5>{{ $product->formatted_price }}</h5>
            @endif
        </div>
    </div>
</div>
