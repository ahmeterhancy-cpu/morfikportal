{{-- Tarih seçimi ve oturum satın alma. Etkinlik ve hibrit kurs sayfası kullanır. Gerekli: $course, $sessions (days yüklü).
     2+ oturumda Takvim/Liste geçişi; 3+ oturumda varsayılan takvim. JavaScript yoksa liste görünür. --}}
@php
    $cal = app(\App\Services\Events\SessionCalendar::class)->build($sessions);
    $toggle = $sessions->count() >= 2;
    $calCfg = ['marked' => $cal['dates'], 'selected' => $cal['dates'][0] ?? null, 'today' => now()->format('Y-m-d'), 'months' => \App\Services\Events\SessionCalendar::monthNames(), 'view' => $toggle ? $cal['view'] : 'list', 'labels' => $cal['labels']];
@endphp
<div class="space-y-4" x-data="monthCalendar(@js($calCfg))">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl">{{ __('Tarih seçin') }}</h2>
        @if ($toggle)
            <div class="inline-flex rounded-md border border-line-strong p-0.5 text-sm" role="group" aria-label="{{ __('Görünüm') }}" x-cloak>
                <button type="button" x-on:click="view = 'calendar'" x-bind:aria-pressed="view === 'calendar' ? 'true' : 'false'" x-bind:class="view === 'calendar' ? 'bg-brand text-white' : 'text-ink hover:text-brand'" class="rounded px-3 py-1.5">{{ __('Takvim') }}</button>
                <button type="button" x-on:click="view = 'list'" x-bind:aria-pressed="view === 'list' ? 'true' : 'false'" x-bind:class="view === 'list' ? 'bg-brand text-white' : 'text-ink hover:text-brand'" class="rounded px-3 py-1.5">{{ __('Liste') }}</button>
            </div>
        @endif
    </div>
    @if ($course->is_live_online)<p class="text-sm text-muted">{{ __('Eğitim canlı olarak online yapılır. Katılım bağlantısı, başlamadan kısa süre önce Panelim › Biletlerim\'de görünür.') }}</p>@endif
    @if ($course->isHybrid())<p class="text-sm text-muted">{{ __('Tarih seçerek alırsınız: oturum biletiniz ve online içeriğe erişiminiz birlikte açılır.') }}</p>@endif

    @if ($toggle)
        <div x-show="view === 'calendar'" x-cloak class="space-y-3">
            <x-ui.month-calendar :label="__('Oturum takvimi')" />
            <p class="text-sm font-medium" x-show="selected" x-text="labels[selected] || ''" aria-live="polite"></p>        </div>
    @endif

    @forelse ($sessions as $s)
        @php($left = feature('event_capacity') ? $s->remainingCapacity() : null)
        @php($dates = $cal['sessions'][$s->id] ?? [])
        <div @if ($toggle) x-show="view === 'list' || @js($dates).includes(selected)" @endif>
            <x-ui.card class="space-y-3">
                <div><p class="font-medium">{{ tr_date_long($s->starts_at, $s->ends_at) }}</p>
                    @if ($s->isMultiDay())
                        <p class="text-sm text-muted">{{ __(':n gün', ['n' => $s->days->count()]) }}@if ($course->is_live_online) · {{ __('Canlı online') }}@elseif ($s->venue) · {{ $s->venue }}@endif</p>
                        <ul class="mt-2 space-y-1 border-l-2 border-brand-100 pl-3 text-sm">@foreach ($s->days as $d)<li @if ($toggle) x-bind:class="view === 'calendar' && selected === '{{ $d->starts_at->format('Y-m-d') }}' ? 'text-brand' : ''" @endif><span class="font-medium">{{ $d->displayLabel($loop->iteration) }}</span> <span class="text-muted">· {{ $d->starts_at->format('H:i') }}–{{ $d->ends_at->format('H:i') }}</span></li>@endforeach</ul>
                    @else
                        <p class="text-sm text-muted">{{ $s->starts_at->format('H:i') }}–{{ $s->ends_at->format('H:i') }}@if ($course->is_live_online) · {{ __('Canlı online') }}@elseif ($s->venue) · {{ $s->venue }}@endif</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <x-ui.price :amount="$s->effectivePrice()" />
                    @if ($left === 0)<x-ui.badge tone="warning">{{ __('Kontenjan doldu') }}</x-ui.badge>
                    @elseif ($left !== null)<x-ui.badge :tone="$left <= 5 ? 'accent' : 'neutral'">{{ __(':n yer kaldı', ['n' => $left]) }}</x-ui.badge>@endif
                </div>
                @if ($left === 0)
                    @if ($s->waitlist_enabled)<form method="POST" action="{{ url('/etkinlikler/oturum/'.$s->id.'/bekleme-listesi') }}">@csrf<x-ui.button type="submit" variant="secondary" class="w-full">{{ __('Bekleme listesine katıl') }}</x-ui.button></form>@endif
                @else
                    <x-site.buy-button type="course_session" :id="$s->id" :label="$s->effectivePrice() === 0 ? __('Ücretsiz kaydol') : __('Sepete ekle')" />
                @endif
            </x-ui.card>
        </div>
    @empty
        <x-ui.empty :title="__('Planlanmış tarih yok')" :text="__('Yeni tarihler eklenince duyuracağız.')" />
    @endforelse
    @if ($course->offersMeetings() && ! $course->hasCurriculum())<p class="text-sm text-muted">✓ {{ __('Eğitimle birlikte :label', ['label' => $course->meetingLabel()]) }}</p>@endif
    <p class="text-sm"><a href="{{ url('/etkinlikler/takvim') }}" class="text-brand underline">{{ __('Tüm etkinlik takvimi') }}</a></p>
</div>
