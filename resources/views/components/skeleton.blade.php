@props(['label'=>'Loading content'])
<div class="skeleton-card" role="status" aria-label="{{ $label }}"><div class="skeleton skeleton-image"></div><div class="skeleton skeleton-line"></div><div class="skeleton skeleton-line short"></div><span class="sr-only">{{ $label }}</span></div>
