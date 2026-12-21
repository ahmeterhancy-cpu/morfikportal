@props(['name', 'title' => null])
<div x-data="{ open: false }" x-on:open-modal-{{ $name }}.window="open = true" x-on:keydown.escape.window="open = false" x-cloak>
    <div x-show="open" class="fixed inset-0 z-50 grid place-items-center p-4" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-ink/50" x-on:click="open = false"></div>
        <div class="relative w-full max-w-lg rounded-lg bg-surface p-6 shadow-pop max-h-[90vh] overflow-auto" x-trap.noscroll="open">
            <div class="flex items-start justify-between gap-4">
                @if ($title)<h2 class="text-xl">{{ $title }}</h2>@endif
                <button type="button" class="ml-auto -mr-2 -mt-2 size-10 grid place-items-center rounded-md hover:bg-line/50" x-on:click="open = false" aria-label="{{ __('Kapat') }}">
                    <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 5l10 10M15 5L5 15"/></svg>
                </button>
            </div>
            <div class="mt-3">{{ $slot }}</div>
        </div>
    </div>
</div>
