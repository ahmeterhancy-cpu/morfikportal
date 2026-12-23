@props(['amount', 'old' => null])
<span {{ $attributes->merge(['class' => 'inline-flex items-baseline gap-2']) }}>
    <span class="font-semibold text-ink">{{ money($amount) }}</span>
    @if ($old && $old > $amount)<s class="text-sm text-muted">{{ money($old) }}</s>@endif
</span>
