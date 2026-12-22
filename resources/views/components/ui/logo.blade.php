{{-- Marka logosu (design/logo kaynağından üretilmiş şeffaf PNG'ler: public/img). size="lg" → sloganlı tam logo --}}
@props(['size' => 'md'])
@php
    $full = $size === 'lg';
    [$file, $w, $h] = $full ? ['logo-full', 800, 200] : ['logo-compact', 760, 177];
@endphp
<img src="{{ asset('img/'.$file.'.png') }}" width="{{ $w }}" height="{{ $h }}" alt="{{ setting('site.name', config('app.name')) }}"
    {{ $attributes->merge(['class' => ($full ? 'h-16 sm:h-20' : 'h-9 sm:h-10').' w-auto']) }}>
