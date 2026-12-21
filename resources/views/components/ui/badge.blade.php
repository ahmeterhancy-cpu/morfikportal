@props(['tone' => 'neutral'])
@php
    $tones = [
        'neutral' => 'bg-line/60 text-ink',
        'brand' => 'bg-brand-50 text-brand',
        'accent' => 'bg-accent-50 text-accent-700',
        'success' => 'bg-success-50 text-success',
        'warning' => 'bg-warning-50 text-warning',
        'danger' => 'bg-danger-50 text-danger',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-sm px-2 py-0.5 text-xs font-medium '.($tones[$tone] ?? $tones['neutral'])]) }}>{{ $slot }}</span>
