@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])
@php
    $base = 'inline-flex items-center justify-center gap-2 font-medium rounded-md border transition-colors disabled:opacity-50 disabled:pointer-events-none whitespace-nowrap';
    $sizes = ['sm' => 'h-9 px-3 text-sm', 'md' => 'h-11 px-5 text-[0.95rem]', 'lg' => 'h-12 px-7 text-base'];
    $variants = [
        'primary' => 'bg-brand text-white border-brand hover:bg-brand-700 hover:border-brand-700',
        'accent' => 'bg-accent text-white border-accent hover:bg-accent-700 hover:border-accent-700',
        'secondary' => 'bg-surface text-ink border-line-strong hover:border-ink',
        'ghost' => 'bg-transparent text-brand border-transparent hover:bg-brand-50',
        'danger' => 'bg-danger text-white border-danger hover:opacity-90',
    ];
    $class = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
