@props(['size' => 'md'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="{{ $size === 'lg' ? 'size-9' : 'size-7' }} text-brand" viewBox="0 0 32 32" fill="none" aria-hidden="true">
        <rect x="2" y="2" width="28" height="28" rx="6" fill="currentColor"/>
        <path d="M9 22V10l7 8 7-8v12" stroke="#faf8f4" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span class="font-serif {{ $size === 'lg' ? 'text-2xl' : 'text-xl' }} font-semibold tracking-tight text-ink">morfik<span class="text-accent">.</span>portal</span>
</span>
