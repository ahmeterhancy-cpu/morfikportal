@props(['title', 'open' => false])
<div x-data="{ open: @js($open) }" class="border-b border-line">
    <button type="button" class="flex w-full items-center justify-between gap-4 py-4 text-left font-medium" x-on:click="open = !open" :aria-expanded="open">
        <span>{{ $title }}</span>
        <svg class="size-5 shrink-0 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 8l5 5 5-5"/></svg>
    </button>
    <div x-show="open" x-collapse x-cloak class="pb-5 text-muted">{{ $slot }}</div>
</div>
