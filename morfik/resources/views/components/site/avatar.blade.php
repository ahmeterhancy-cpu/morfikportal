{{-- Eğitmen fotoğrafı; yoksa baş harfler. $class ile boyut/şekil verilir. --}}
@props(['profile', 'alt' => null])
@if ($profile->photo_url)
    <img src="{{ $profile->photo_url }}" alt="{{ $alt ?? $profile->name }}" loading="lazy" {{ $attributes->merge(['class' => 'object-cover']) }}>
@else
    <span role="img" aria-label="{{ $alt ?? $profile->name }}" {{ $attributes->merge(['class' => 'grid place-items-center bg-brand-50 font-semibold text-brand']) }}>{{ $profile->initials }}</span>
@endif
