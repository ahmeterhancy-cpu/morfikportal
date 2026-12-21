@props(['title', 'link' => null, 'linkLabel' => null])
<div class="mb-6 flex items-end justify-between gap-4">
    <h2 class="text-2xl md:text-3xl">{{ $title }}</h2>
    @if ($link)<a href="{{ url($link) }}" class="shrink-0 text-sm font-medium text-brand hover:underline">{{ $linkLabel ?? __('Tümünü gör') }} →</a>@endif
</div>
