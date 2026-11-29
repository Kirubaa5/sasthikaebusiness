@props(['product'])
<article class="product-card">
    <a class="product-image" href="{{ route('products.show', $product['slug']) }}"><img src="{{ asset($product['image']) }}" alt="{{ $product['name'] }} — supplied Sasthika pack artwork" width="600" height="720" loading="lazy"><span class="product-view">Explore product <x-icon name="arrow-up-right" /></span></a>
    <div class="product-meta"><span>{{ config('storefront.categories.'.$product['category'], 'Bird seeds') }}</span><span>{{ $product['weight'] }}</span></div>
    <h3><a href="{{ route('products.show', $product['slug']) }}">{{ $product['name'] }}</a></h3>
    <p class="product-price">Price & availability to be confirmed</p>
</article>
