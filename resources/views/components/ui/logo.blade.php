{{-- Marka logosu (design/logo/morfikportal-mor-logo.jpeg kaynağından şeffaf PNG'ler: public/img).
     md (varsayılan) ve lg → sloganlı tam logo; sm → slogansız kısa logo (dar yerler için). --}}
@props(['size' => 'md'])
@php
    [$file, $w, $h] = $size === 'sm' ? ['logo-compact', 696, 140] : ['logo-full', 900, 260];
    $class = match ($size) {
        'sm' => 'h-9 sm:h-10',
        'lg' => 'h-16 sm:h-20',
        default => 'h-12 sm:h-14 lg:h-16',
    };
@endphp
<img src="{{ asset('img/'.$file.'.png') }}" width="{{ $w }}" height="{{ $h }}" alt="{{ setting('site.name', config('app.name')) }}"
    {{ $attributes->merge(['class' => $class.' w-auto']) }}>
