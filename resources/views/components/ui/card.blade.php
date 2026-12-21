@props(['href' => null, 'padding' => 'p-5'])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'block rounded-lg border border-line bg-surface shadow-card '.$padding.($href ? ' transition-shadow hover:shadow-pop' : '')]) }}>{{ $slot }}</{{ $tag }}>
