@props(['label', 'value', 'icon' => 'chart', 'href' => null, 'note' => null, 'tone' => 'brand'])
@php($tones = ['brand' => 'bg-brand-50 text-brand', 'accent' => 'bg-accent-50 text-accent', 'success' => 'bg-success-50 text-success', 'warning' => 'bg-warning-50 text-warning'])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group flex items-start gap-4 rounded-lg border border-line bg-surface p-5 shadow-card'.($href ? ' transition hover:border-line-strong hover:shadow-pop' : '')]) }}>
    <span class="grid size-10 shrink-0 place-items-center rounded-md {{ $tones[$tone] ?? $tones['brand'] }}"><x-layouts.icon :name="$icon" class="size-5" /></span>
    <span class="min-w-0">
        <span class="block text-sm text-muted">{{ $label }}</span>
        <span class="mt-0.5 block text-2xl font-semibold tracking-tight tabular-nums">{{ $value }}</span>
        @if ($note)<span class="block text-xs text-muted">{{ $note }}</span>@endif
    </span>
</{{ $tag }}>
