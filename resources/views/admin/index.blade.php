@extends('admin.layout', ['title' => $definition['label']])
@section('content')
    @unless($definition['no_create'] ?? false)<p><a class="button" href="{{ route('admin.resources.create', $resource) }}">Create {{ strtolower($definition['label']) }}</a></p>@endunless
    <div class="prose">
        @forelse($records as $record)
            <article class="section-heading">
                <div><h2><a href="{{ route('admin.resources.edit', [$resource, $record->getKey()]) }}">#{{ $record->getKey() }} {{ $record->name ?? $record->title ?? $record->email ?? $record->key ?? ($resource === 'inventory' ? 'Variant #'.$record->product_variant_id.' — '.$record->quantity.' units' : 'Record') }}</a></h2>
                    @if($resource === 'products' || $resource === 'posts' || $resource === 'categories')<p>{{ $record->is_published ? 'Published' : 'Draft' }}</p>@endif
                    @if($resource === 'contacts')<p>Status: {{ $record->status }}</p>@endif
                    @if($resource === 'newsletter')<p>Subscribed: {{ $record->subscribed_at?->format('Y-m-d H:i') }}</p>@endif
                </div>
                <a class="button button-outline" href="{{ route('admin.resources.edit', [$resource, $record->getKey()]) }}">{{ ($definition['no_edit'] ?? false) ? 'View / unsubscribe' : 'Edit / delete' }}</a>
            </article>
        @empty<p>No records yet.</p>@endforelse
    </div>
    <nav class="pagination" aria-label="Pagination">@if($records->previousPageUrl())<a class="button button-outline" href="{{ $records->previousPageUrl() }}">Previous</a>@endif <span>Page {{ $records->currentPage() }} of {{ $records->lastPage() }}</span> @if($records->nextPageUrl())<a class="button button-outline" href="{{ $records->nextPageUrl() }}">Next</a>@endif</nav>
@endsection
