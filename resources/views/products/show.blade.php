<x-layout :title="$product['name']">
<div class="shell">
    <nav aria-label="Breadcrumb" class="breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span><a href="{{ route('shop') }}">Shop seeds</a><span>/</span><span>{{ $product['name'] }}</span></nav>
    <section class="product-detail">
        <div>
            <div class="detail-image" data-gallery-main>
                @if($product['image'])
                    <img src="{{ asset($product['image']) }}" alt="{{ $product['name'] }}" width="900" height="1100" fetchpriority="high">
                @else
                    <p class="image-placeholder">Product image awaiting approval.</p>
                @endif
            </div>
            @if(!empty($product['images']) && $product['images']->count())
                <div class="gallery-thumbnails" aria-label="Product image gallery">
                    @foreach($product['images'] as $image)
                        <button type="button" data-gallery-src="{{ asset($image->path) }}" data-gallery-alt="{{ $image->alt ?: $product['name'] }}" aria-label="View image {{ $loop->iteration }}">
                            <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?: $product['name'] }}" width="100" height="100" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="detail-copy">
            <p class="eyebrow">THE SASTHIKA SEED COLLECTION</p>
            <h1>{{ $product['name'] }}</h1>
            <div class="detail-description prose">{!! app(\App\Services\RichTextSanitizer::class)->sanitize($product['description'] ?? '') !!}</div>
            @if(config('storefront.catalog_source') === 'preview')
                <p class="label">CATALOG PREVIEW</p>
            @endif
            <hr>
            <dl class="product-facts">
                <div><dt>Packet weight</dt><dd>{{ $product['weight'] ?: 'To be confirmed' }}</dd></div>
                <div><dt>Price</dt><dd>{{ $product['price_minor'] !== null ? 'INR '.number_format($product['price_minor']/100, 2) : 'To be confirmed' }}</dd></div>
                <div><dt>Availability</dt><dd>{{ !isset($product['stock']) ? 'To be confirmed' : ($product['stock'] > 0 ? 'In stock' : 'Out of stock') }}</dd></div>
                @foreach(['sku'=>'SKU','seed_variety'=>'Seed variety','seed_quantity'=>'Seed quantity','growing_season'=>'Growing season'] as $field => $label)
                    @if(isset($product[$field]))
                        <div><dt>{{ $label }}</dt><dd>{{ $product[$field] }}</dd></div>
                    @endif
                @endforeach
                @foreach($product['attributes'] ?? [] as $attribute)
                    <div><dt>{{ $attribute->name }}</dt><dd>{{ $attribute->value }}</dd></div>
                @endforeach
            </dl>
            @if(!empty($product['variants']) && $product['variants']->count())
                <form action="{{ route('cart.add') }}" method="POST" class="form-stack">
                    @csrf
                    <div class="variant-picker">
                        <label for="product-variant">Choose a packet</label>
                        <select id="product-variant" name="product_variant_id" data-variant-select>
                            @foreach($product['variants'] as $variant)
                                <option value="{{ $variant->id }}">{{ $variant->name }} — {{ $variant->weight }} — {{ $variant->price_minor !== null ? 'INR '.number_format($variant->price_minor / 100, 2) : 'Price unconfirmed' }} — {{ $variant->inventory === null ? 'Availability unconfirmed' : ($variant->inventory->quantity > 0 ? 'In stock' : 'Out of stock') }}</option>
                            @endforeach
                        </select>
                        @foreach($product['variants'] as $variant)
                            <dl class="product-facts" data-variant-detail="{{ $variant->id }}" @if(!$loop->first) hidden @endif>
                                <div><dt>SKU</dt><dd>{{ $variant->sku }}</dd></div>
                                <div><dt>Seed quantity</dt><dd>{{ $variant->seed_quantity ?? 'To be confirmed' }}</dd></div>
                                <div><dt>Stock quantity</dt><dd>{{ $variant->inventory?->quantity ?? 'To be confirmed' }}</dd></div>
                            </dl>
                        @endforeach
                    </div>
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="button button-full">Add to bag <x-icon name="shopping-bag" /></button>
                </form>
            @else
                <button type="button" class="button button-full" disabled>Online ordering coming soon <x-icon name="shopping-bag" /></button>
            @endif
            <a href="{{ route('contact') }}" class="button button-outline button-full">Ask about this product <x-icon name="arrow-up-right" /></a>
            <div class="product-accordions">
                <details open>
                    <summary>About this product <x-icon name="chevron-down" /></summary>
                    <p>Claims printed on supplied pack artwork have not been independently verified. Please contact Sasthika to confirm suitability and usage.</p>
                </details>
                @foreach(['germination_info'=>'Germination information','sowing_instructions'=>'Sowing instructions','cultivation_details'=>'Cultivation details'] as $field => $label)
                    @if(!empty($product[$field]))
                        <details>
                            <summary>{{ $label }} <x-icon name="chevron-down" /></summary>
                            <div class="prose">{!! app(\App\Services\RichTextSanitizer::class)->sanitize($product[$field]) !!}</div>
                        </details>
                    @endif
                @endforeach
                <details>
                    <summary>Ingredients & usage <x-icon name="chevron-down" /></summary>
                    <p>Where verified guidance is not listed, please contact Sasthika before selecting food for your bird.</p>
                </details>
                <details>
                    <summary>Shipping & returns <x-icon name="chevron-down" /></summary>
                    <p><a class="text-link" href="{{ route('policies.show','shipping-returns') }}">View policy status</a>.</p>
                </details>
            </div>
        </div>
    </section>
    @if($related->isNotEmpty())
        <section class="section">
            <h2>Explore related seeds.</h2>
            <div class="product-grid">
                @foreach($related as $item)
                    <x-product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif
    <div class="back-collection">
        <a href="{{ route('shop') }}" class="text-link">Explore the full collection <x-icon name="arrow-right" /></a>
    </div>
</div>
</x-layout>
