<x-layout :title="$post->seo_title ?: $post->title" :description="$post->seo_description ?: ($post->excerpt ?: 'Read this story from the Sasthika journal.')">
    <x-page-heading :title="$post->title" eyebrow="THE SASTHIKA JOURNAL">{{ $post->excerpt }}</x-page-heading>
    <article class="shell section section-topless article-body">
        <div class="prose">
            <p class="muted">
                @if($post->author)By {{ $post->author->name }} · @endif
                <time datetime="{{ $post->published_at->toAtomString() }}">{{ $post->published_at->format('j F Y') }}</time>
                @if($post->category) · <a href="{{ route('blogs.index', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a>@endif
            </p>
            @if($post->featured_image)
                <figure><img src="{{ asset($post->featured_image) }}" alt="{{ $post->title }}" decoding="async"></figure>
            @endif
            {!! $bodyHtml !!}
        </div>
        @if($post->tags->isNotEmpty())
            <nav aria-label="Article tags">
                <p class="eyebrow">EXPLORE THESE TOPICS</p>
                @foreach($post->tags as $tag)<a class="label" href="{{ route('blogs.index', ['tag' => $tag->slug]) }}">{{ $tag->name }}</a> @endforeach
            </nav>
        @endif
        <p><a class="text-link" href="{{ route('blogs.index') }}">Back to the journal <x-icon name="arrow-right" /></a></p>
    </article>
    @if($relatedPosts->isNotEmpty())
        <section class="shell section section-topless" aria-labelledby="related-articles-title">
            <div class="section-heading"><div><p class="eyebrow">KEEP READING</p><h2 id="related-articles-title">Related stories</h2></div></div>
            <div class="article-grid">@foreach($relatedPosts as $relatedPost)<x-post-card :post="$relatedPost" />@endforeach</div>
        </section>
    @endif
</x-layout>
