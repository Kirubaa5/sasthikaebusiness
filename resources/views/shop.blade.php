<x-layout title="Shop the seed collection">
    <x-page-heading title="The seed collection" eyebrow="EXPLORE SASTHIKA">A closer look at mixed seeds, millets and single seeds.</x-page-heading>
    <section class="shell section section-topless" data-catalog>
        <form action="{{ route('shop') }}" method="get" class="shop-filters" data-catalog-form>
            <div class="filter-search"><label for="q">Search seeds</label><div class="input-with-icon"><x-icon name="search" /><input id="q" name="q" type="search" maxlength="100" value="{{ $filters['q'] }}" placeholder="What are you looking for?"></div></div>
            <div><label for="category">Category</label><select id="category" name="category"><option value="">All seeds</option>@foreach($categories as $slug=>$label)<option value="{{ $slug }}" @selected($filters['category']===$slug)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="sort">Sort by</label><select name="sort" id="sort">@foreach(['name-asc'=>'Name: A–Z','name-desc'=>'Name: Z–A','price-asc'=>'Price: low to high','price-desc'=>'Price: high to low','newest'=>'Newest'] as $value=>$label)<option value="{{ $value }}" @selected($filters['sort']===$value)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="collection">Collection</label><select id="collection" name="collection"><option value="">All collections</option><option value="featured" @selected(($filters['collection'] ?? '')==='featured')>Featured</option><option value="seasonal" @selected(($filters['collection'] ?? '')==='seasonal')>Seasonal</option></select></div>
            <div><label for="min_price">Minimum price (INR)</label><input id="min_price" name="min_price" type="number" min="0" max="99999999" step="0.01" value="{{ $filters['min_price'] ?? '' }}"></div>
            <div><label for="max_price">Maximum price (INR)</label><input id="max_price" name="max_price" type="number" min="0" max="99999999" step="0.01" value="{{ $filters['max_price'] ?? '' }}"></div>
            <button type="submit" class="button">Apply <x-icon name="sliders-horizontal" /></button>
        </form>
        @if($errors->any())<div class="form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <p data-catalog-status role="status" aria-live="polite"></p>
        <div data-catalog-results>@include('partials.catalog-results')</div>
    </section>
</x-layout>
