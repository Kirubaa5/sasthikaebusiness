@props(['title', 'text', 'icon'=>'sprout'])
<div {{ $attributes->merge(['class'=>'empty-state']) }}><x-icon :name="$icon" /><h3>{{ $title }}</h3><p>{{ $text }}</p>{{ $slot }}</div>
