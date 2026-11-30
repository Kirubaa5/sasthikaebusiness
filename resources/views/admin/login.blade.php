@extends('admin.layout', ['title' => 'Admin sign in'])
@section('content')
    <form method="post" action="{{ route('admin.login.store') }}" class="form-stack">
        @csrf
        <div class="form-field"><label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required autocomplete="username"></div>
        <div class="form-field"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
        <button class="button" type="submit">Sign in</button>
        <p class="muted">Access is limited to authorized administrators and editors. Contact your site operator if you need access.</p>
    </form>
@endsection
