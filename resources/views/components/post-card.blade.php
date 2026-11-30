@props(['post'])
<article class="article-card">
    @if($post->featured_image)
        <a href="{{ route('blogs.show', $post->slug) }}" tabindex="-1" aria-hidden="true">
            <img src="{{ asset($post->featured_image) }}" alt="" loading="lazy" decoding="async">
        </a>
    @endif
    @if($post->category)
        <p class="eyebrow"><a href="{{ route('blogs.index', ['category' => $post->category->slug]) }}">{{ $post->category->name }}</a></p>
    @else
        <p class="eyebrow">THE JOURNAL</p>
    @endif
    <h2><a href="{{ route('blogs.show', $post->slug) }}">{{ $post->title }}</a></h2>
    <p class="muted">
        @if($post->author)By {{ $post->author->name }} · @endif
        <time datetime="{{ $post->published_at->toAtomString() }}">{{ $post->published_at->format('j F Y') }}</time>
    </p>
    @if($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
    @if($post->tags->isNotEmpty())
        <p>@foreach($post->tags as $tag)<a class="label" href="{{ route('blogs.index', ['tag' => $tag->slug]) }}">{{ $tag->name }}</a> @endforeach</p>
    @endif
    <a class="text-link" href="{{ route('blogs.show', $post->slug) }}">Read story <x-icon name="arrow-right" /></a>
</article>
