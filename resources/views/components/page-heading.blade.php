@props(['title','eyebrow'=>'SASTHIKA EBUSINESS'])
<header class="page-heading shell"><nav aria-label="Breadcrumb" class="breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>{{ $title }}</span></nav><p class="eyebrow">{{ $eyebrow }}</p><h1>{{ $title }}</h1>@if($slot->isNotEmpty())<div class="page-intro">{{ $slot }}</div>@endif</header>
