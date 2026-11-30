@php($total = $products instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $products->total() : $products->count())
<div class="results-heading"><p>{{ $total }} {{ Str::plural('product', $total) }}</p><a href="{{ route('shop') }}" class="text-link">Clear filters</a></div>
<p class="notice">{{ config('storefront.catalog_source') === 'preview' ? 'Catalog preview. Prices and availability are not confirmed; online ordering is not yet open.' : 'Explore the published collection. Online ordering is not yet open; contact us with product questions.' }}</p>
@if($products->count())
<div class="product-grid">@foreach($products as $product)<x-product-card :product="$product" />@endforeach</div>
@if($products instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="pagination">{{ $products->links() }}</div>@endif
@else
<x-empty-state title="No seeds found" text="Try a different search or explore all categories." icon="search"><a class="button" href="{{ route('shop') }}">View all seeds <x-icon name="arrow-right" /></a></x-empty-state>
@endif
