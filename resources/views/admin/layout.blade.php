<x-layout :title="$title ?? 'Administration'">
    <section class="section shell">
        <div class="section-heading"><div><p class="eyebrow">SASTHIKA ADMINISTRATION</p><h1>{{ $title ?? 'Content management' }}</h1></div>
            @auth<form method="post" action="{{ route('admin.logout') }}">@csrf<button class="button button-outline" type="submit">Sign out</button></form>@endauth
        </div>
        @auth
            <nav class="account-nav" aria-label="Administration">
                <a class="text-link" href="{{ route('admin.home') }}">Admin home</a>
                @foreach(\App\Http\Controllers\Admin\Resources::all() as $key => $item)
                    @can(\App\Http\Controllers\Admin\Resources::ability($item))<a class="text-link" href="{{ route('admin.resources.index', $key) }}">{{ $item['label'] }}</a>@endcan
                @endforeach
            </nav>
        @endauth
        @if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div class="notice" role="alert"><p>Please correct the following:</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </section>
</x-layout>
