<x-layout :title="$title ?? 'Administration'">
    <section class="section shell" style="padding-top: 32px;">
        <div class="admin-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--line); padding-bottom: 24px; margin-bottom: 32px; flex-wrap: wrap; gap: 20px;">
            <div>
                <p class="eyebrow" style="margin-bottom: 6px;">SASTHIKA ADMINISTRATION</p>
                <h1 style="font-size: 2.2rem; margin: 0;">{{ $title ?? 'Content management' }}</h1>
            </div>
            @auth
                <form method="post" action="{{ route('admin.logout') }}" style="margin: 0;">
                    @csrf
                    <button class="button button-outline" type="submit" style="min-height: 40px; padding: 10px 20px;">Sign out</button>
                </form>
            @endauth
        </div>

        @auth
            <div class="admin-nav-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; background: #f0f3ea; padding: 16px; border-radius: 6px; border: 1px solid var(--line); margin-bottom: 36px;">
                <a href="{{ route('admin.home') }}" style="display: block; padding: 8px 12px; font-size: 12px; font-weight: 600; background: {{ request()->routeIs('admin.home') ? 'var(--green)' : '#fffefa' }}; color: {{ request()->routeIs('admin.home') ? '#fff' : 'var(--ink)' }}; border-radius: 3px; border: 1px solid #d4dec8; text-align: center; transition: background 0.2s;">Dashboard</a>
                @foreach(\App\Http\Controllers\Admin\Resources::all() as $key => $item)
                    @can(\App\Http\Controllers\Admin\Resources::ability($item))
                        <a href="{{ route('admin.resources.index', $key) }}" style="display: block; padding: 8px 12px; font-size: 12px; font-weight: 600; background: {{ request()->is('admin/'.$key.'*') ? 'var(--green)' : '#fffefa' }}; color: {{ request()->is('admin/'.$key.'*') ? '#fff' : 'var(--ink)' }}; border-radius: 3px; border: 1px solid #d4dec8; text-align: center; transition: background 0.2s;">{{ $item['label'] }}</a>
                    @endcan
                @endforeach
            </div>
        @endauth

        @if(session('status'))
            <div class="notice" role="status" style="margin-bottom: 24px;">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="form-error" role="alert" style="margin-bottom: 24px;">
                <p style="font-weight: 600; margin-bottom: 8px;">Please correct the following:</p>
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="admin-content-card" style="background: #fffefa; border: 1px solid var(--line); border-radius: 6px; padding: 36px; box-shadow: 0 4px 20px rgba(0,0,0,0.02);">
            @yield('content')
        </div>
    </section>
</x-layout>
