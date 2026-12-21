@props(['title', 'text' => null])
<div class="rounded-lg border border-dashed border-line-strong bg-surface/60 px-6 py-12 text-center">
    <p class="font-serif text-xl">{{ $title }}</p>
    @if ($text)<p class="mx-auto mt-2 max-w-md text-muted">{{ $text }}</p>@endif
    @if (trim((string) $slot) !== '')<div class="mt-5">{{ $slot }}</div>@endif
</div>
