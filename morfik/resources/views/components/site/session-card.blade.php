@props(['session'])
@php($course = $session->course)
@php($left = feature('event_capacity') ? $session->remainingCapacity() : null)
<x-ui.card :href="$course->publicUrl()" class="flex gap-4">
    <div class="w-16 shrink-0 rounded-md bg-brand-50 py-2 text-center text-brand">
        <p class="text-2xl font-semibold leading-none">{{ $session->starts_at->format('d') }}</p>
        <p class="mt-1 text-xs uppercase">{{ $session->starts_at->translatedFormat('M') }}</p>
    </div>
    <div class="min-w-0 flex-1">
        @if ($course->is_live_online || $course->format || $course->isHybrid())<p class="text-xs font-semibold uppercase tracking-wide text-brand">{{ $course->kindLabel() }}</p>@endif
        <h3 class="text-lg leading-snug">{{ $course->title }}</h3>
        <p class="mt-1 text-sm text-muted">@if ($session->isMultiDay()){{ tr_date_long($session->starts_at, $session->ends_at) }} · {{ __(':n gün', ['n' => $session->dayCount()]) }}@else{{ tr_date_long($session->starts_at) }} · {{ $session->starts_at->format('H:i') }}@endif@if (! $course->is_live_online && $session->venue) · {{ $session->venue }}@endif</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-ui.price :amount="$session->effectivePrice()" />
            @if ($left === 0)<x-ui.badge tone="warning">{{ __('Dolu') }}</x-ui.badge>
            @elseif ($left !== null)<x-ui.badge :tone="$left <= 5 ? 'accent' : 'neutral'">{{ __(':n yer kaldı', ['n' => $left]) }}</x-ui.badge>@endif
        </div>
    </div>
</x-ui.card>
