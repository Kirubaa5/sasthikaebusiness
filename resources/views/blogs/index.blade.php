<x-layout title="The journal" description="Read the latest published stories and guides from Sasthika.">
    <x-page-heading title="Room for stories to grow." eyebrow="THE SASTHIKA JOURNAL">
        {{ $preview ? 'A future home for product stories and reviewed guides.' : 'Product stories and reviewed guides from Sasthika.' }}
    </x-page-heading>
    <section class="shell section section-topless">
        @unless($preview)
            <form action="{{ route('blogs.index') }}" method="get" class="shop-filters">
                <div class="filter-search">
                    <label for="blog-search">Search the journal</label>
                    <div class="input-with-icon"><x-icon name="search" /><input id="blog-search" name="q" type="search" maxlength="100" value="{{ $filters['q'] }}" placeholder="Find a story or guide"></div>
                </div>
                <div>
                    <label for="blog-category">Category</label>
                    <select id="blog-category" name="category">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="blog-tag">Tag</label>
                    <select id="blog-tag" name="tag">
                        <option value="">All tags</option>
                        @foreach($tags as $tag)
                            <option value="{{ $tag->slug }}" @selected($filters['tag'] === $tag->slug)>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="button">Apply <x-icon name="sliders-horizontal" /></button>
            </form>
            <div class="results-heading">
                <p>{{ $posts->total() }} {{ Str::plural('article', $posts->total()) }}</p>
                <a href="{{ route('blogs.index') }}" class="text-link">Clear filters</a>
            </div>
        @endunless
        @if($errors->any())
            <div class="form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        @if($posts->isNotEmpty())
            <div class="article-grid">
                @foreach($posts as $post)<x-post-card :post="$post" />@endforeach
            </div>
        @elseif(!$preview && ($filters['q'] !== '' || $filters['category'] !== '' || $filters['tag'] !== '' || $posts->total() > 0))
            <x-empty-state title="No stories found" text="Try another search, change a filter, or return to the first page of the journal." icon="search">
                <a class="button" href="{{ route('blogs.index') }}">View all stories <x-icon name="arrow-right" /></a>
            </x-empty-state>
        @else
            <x-empty-state title="The first chapter is still growing." text="No articles or growing guides have been approved yet. We will not fill this space with invented advice or product claims." icon="book-open">
                <a href="{{ route('shop') }}" class="button">Explore the seed collection <x-icon name="arrow-right" /></a>
            </x-empty-state>
        @endif
        @if(!$preview && $posts->hasPages())
            <nav class="results-heading" aria-label="Journal pagination">
                <div>@if($posts->previousPageUrl())<a class="text-link" href="{{ $posts->previousPageUrl() }}" rel="prev">Previous page</a>@endif</div>
                <p>Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</p>
                <div>@if($posts->nextPageUrl())<a class="text-link" href="{{ $posts->nextPageUrl() }}" rel="next">Next page <x-icon name="arrow-right" /></a>@endif</div>
            </nav>
        @endif
    </section>
</x-layout>
