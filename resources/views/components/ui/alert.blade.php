@props(['tone' => 'info'])
@php
    $tones = [
        'info' => 'bg-brand-50 text-brand border-brand-100',
        'success' => 'bg-success-50 text-success border-success/20',
        'warning' => 'bg-warning-50 text-warning border-warning/20',
        'danger' => 'bg-danger-50 text-danger border-danger/20',
    ];
@endphp
<div role="{{ in_array($tone, ['danger', 'warning']) ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'rounded-md border px-4 py-3 text-sm '.($tones[$tone] ?? $tones['info'])]) }}>{{ $slot }}</div>
