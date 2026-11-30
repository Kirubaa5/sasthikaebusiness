@props(['product'])
<article class="product-card">
    <a class="product-image" href="{{ route('products.show', $product['slug']) }}">@if($product['image'])<img src="{{ asset($product['image']) }}" alt="{{ $product['name'] }}" width="600" height="720" loading="lazy">@else<span class="image-placeholder">Image awaiting approval</span>@endif<span class="product-view">Explore product <x-icon name="arrow-up-right" /></span></a>
    <div class="product-meta"><span>{{ $product['category_name'] ?? config('storefront.categories.'.$product['category'], 'Bird seeds') }}</span><span>{{ $product['weight'] }}</span></div>
    <h3><a href="{{ route('products.show', $product['slug']) }}">{{ $product['name'] }}</a></h3>
    <p class="product-price">@if($product['price_minor'] !== null){{ !empty($product['variants']) && $product['variants']->count() > 1 ? 'From ' : '' }}INR {{ number_format($product['price_minor'] / 100, 2) }}@else Price to be confirmed @endif</p>
    <p class="product-price">{{ !isset($product['stock']) ? 'Availability to be confirmed' : ($product['stock'] > 0 ? 'In stock' : 'Out of stock') }}</p>
</article>
