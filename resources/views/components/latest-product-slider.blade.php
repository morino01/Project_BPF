@props(['products', 'title'])

<div class="latest-product__text">
    <h4>{{ $title }}</h4>
    <div class="latest-product__slider owl-carousel">
        @foreach ($products->chunk(3) as $chunk)
            <div class="latest-prdouct__slider__item">
                @foreach ($chunk as $product)
                    <a href="{{ route('shop.show', $product) }}" class="latest-product__item">
                        <div class="latest-product__item__pic">
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                        </div>
                        <div class="latest-product__item__text">
                            <h6>{{ $product->name }}</h6>
                            <span>{{ $product->formatted_price }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
