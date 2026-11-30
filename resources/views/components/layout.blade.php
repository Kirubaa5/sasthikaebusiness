@props(['title' => null, 'description' => 'Explore the Sasthika ebusiness bird seed collection.'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description }}">
    @if(config('storefront.catalog_source') === 'preview')<meta name="robots" content="noindex,nofollow">@endif
    <meta name="theme-color" content="#173e2c">
    <title>{{ $title ? $title.' — ' : '' }}{{ ($business['name'] ?? config('storefront.name')) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="storefront" @keydown.escape.window="closePanels()">
    <a href="#main" class="skip-link">Skip to content</a>
    <div class="announcement"><span>THE SASTHIKA SEED COLLECTION</span><span class="announcement-note">{{ $business['announcement'] ?? (config('storefront.catalog_source') === 'preview' ? 'Catalog preview · Online ordering coming soon' : 'Explore the collection · Online ordering coming soon') }}</span></div>
    <header class="site-header">
        <div class="shell header-inner">
            <a href="{{ route('home') }}" aria-label="Sasthika ebusiness home" class="brand"><img src="{{ asset('media/logo.webp') }}" width="210" height="122" alt="Sasthika ebusiness"></a>
            <nav class="desktop-nav" aria-label="Main navigation">
                @foreach(['home'=>'Home','shop'=>'Shop seeds','about'=>'Our story','blogs.index'=>'The journal','contact'=>'Contact'] as $route=>$label)
                    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="header-actions">
                <button type="button" class="icon-button" aria-label="Open search" :aria-expanded="searchOpen" @click="searchOpen = true; $nextTick(() => $refs.searchInput.focus())"><x-icon name="search" /></button>
                <a href="{{ route('account') }}" class="icon-button account-link" aria-label="Customer account"><x-icon name="user-round" /></a>
                <a href="{{ route('cart') }}" class="icon-button" aria-label="Shopping bag"><x-icon name="shopping-bag" /></a>
                <button type="button" class="icon-button menu-toggle" aria-label="Open navigation" :aria-expanded="menuOpen" aria-controls="mobile-navigation" @click="menuOpen = !menuOpen"><x-icon name="menu" /></button>
            </div>
        </div>
        <nav id="mobile-navigation" class="mobile-nav shell" x-show="menuOpen" x-cloak aria-label="Mobile navigation">
            @foreach(['home'=>'Home','shop'=>'Shop seeds','about'=>'Our story','blogs.index'=>'The journal','contact'=>'Contact','account'=>'My account'] as $route=>$label)<a href="{{ route($route) }}">{{ $label }}<x-icon name="arrow-up-right" /></a>@endforeach
        </nav>
    </header>
    <div class="search-overlay" x-show="searchOpen" x-cloak x-trap.inert.noscroll="searchOpen" @click.self="searchOpen = false" role="dialog" aria-modal="true" aria-labelledby="search-title">
        <div class="search-panel">
            <div class="section-heading"><h2 id="search-title">Find your seeds.</h2><button class="icon-button" @click="searchOpen = false" aria-label="Close search"><x-icon name="x" /></button></div>
            <form action="{{ route('shop') }}" method="get" class="search-form"><label for="site-search">Search the collection</label><div class="input-row"><input x-ref="searchInput" type="search" name="q" id="site-search" placeholder="Try millet or mixed seeds" maxlength="100"><button class="button" type="submit">Search <x-icon name="arrow-right" /></button></div></form>
            <p class="muted">Explore mixed seeds, millets and single seeds.</p>
        </div>
    </div>
    @if(session('status'))<div class="shell notice" role="status">{{ session('status') }}</div>@endif
    @if(isset($errors) && $errors->any())<div class="shell form-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <main id="main">{{ $slot }}</main>
    <section class="newsletter" aria-labelledby="newsletter-title"><div class="shell newsletter-inner"><div><p class="eyebrow">A LITTLE MORE FROM SASTHIKA</p><h2 id="newsletter-title">Good things, worth keeping up with.</h2><p>Collection news and stories, when they’re ready.</p></div>@if(config('storefront.catalog_source') === 'database')<form class="newsletter-form" action="{{ route('newsletter.store') }}" method="post">@csrf<label for="newsletter-email">Email newsletter</label><div class="input-row"><input id="newsletter-email" name="email" type="email" maxlength="254" required placeholder="Your email address"><button type="submit" class="button">Join the list <x-icon name="arrow-right" /></button></div><label class="consent"><input type="checkbox" name="consent" value="1" required> I agree to receive collection news. Contact Sasthika to unsubscribe.</label><small>We store your email for collection updates. <a href="{{ route('policies.show','privacy') }}">Privacy information</a></small></form>@else<div class="newsletter-form"><label for="newsletter-email">Email newsletter</label><div class="input-row"><input id="newsletter-email" type="email" placeholder="Your email address" disabled aria-describedby="newsletter-note"><button type="button" class="button" disabled>Join the list <x-icon name="arrow-right" /></button></div><small id="newsletter-note">Subscriptions are not open yet. No email addresses are collected.</small></div>@endif</div></section>
    <footer class="site-footer"><div class="shell footer-grid"><div class="footer-brand"><a href="{{ route('home') }}">Sasthika<span>ebusiness</span></a><p>A collection of bird seeds.<br>A little closer to nature.</p></div><div><h3>Explore</h3><a href="{{ route('shop') }}">Shop the collection</a><a href="{{ route('about') }}">Our story</a><a href="{{ route('blogs.index') }}">The journal</a></div><div><h3>Here to help</h3><a href="{{ route('contact') }}">Contact us</a><a href="{{ route('account') }}">Your account</a><a href="{{ route('policies.show', 'shipping-returns') }}">Shipping & returns</a></div><div><h3>Get in touch</h3><a href="tel:{{ ($business['phone'] ?? config('storefront.phone')) }}">{{ ($business['phone'] ?? config('storefront.phone')) }}</a><p>Have a question about a product?<br>Let’s talk.</p></div></div><div class="shell footer-bottom"><p>© {{ date('Y') }} Sasthika ebusiness</p><div><a href="{{ route('policies.show','privacy') }}">Privacy</a><a href="{{ route('policies.show','terms') }}">Terms & conditions</a></div><span>Made for the little things.</span></div></footer>
    <div class="toast" x-show="toast" x-cloak x-transition role="status" aria-live="polite"><span x-text="toast"></span><button type="button" class="icon-button" @click="toast = ''" aria-label="Dismiss notification"><x-icon name="x" /></button></div>
    <noscript><div class="no-script">JavaScript is off. Browse and search the collection from the <a href="{{ route('shop') }}">shop page</a>.</div></noscript>
</body>
</html>
