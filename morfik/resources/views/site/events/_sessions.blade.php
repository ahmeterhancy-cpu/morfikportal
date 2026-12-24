{{-- Tarih seçimi ve oturum satın alma. Etkinlik ve hibrit kurs sayfası kullanır. Gerekli: $course, $sessions --}}
<div class="flex items-center justify-between gap-3"><h2 class="text-xl">{{ __('Tarih seçin') }}</h2><a href="{{ url('/etkinlikler/takvim') }}" class="text-sm text-brand underline">{{ __('Takvim') }}</a></div>
@if ($course->is_live_online)<p class="text-sm text-muted">{{ __('Eğitim canlı olarak online yapılır. Katılım bağlantısı, başlamadan kısa süre önce Panelim › Biletlerim\'de görünür.') }}</p>@endif
@if ($course->isHybrid())<p class="text-sm text-muted">{{ __('Tarih seçerek alırsınız: oturum biletiniz ve online içeriğe erişiminiz birlikte açılır.') }}</p>@endif
@forelse ($sessions as $s)
    @php($left = feature('event_capacity') ? $s->remainingCapacity() : null)
    <x-ui.card class="space-y-3">
        <div><p class="font-medium">{{ tr_date_long($s->starts_at, $s->ends_at) }}</p>
            @if ($s->isMultiDay())
                <p class="text-sm text-muted">{{ __(':n gün', ['n' => $s->days->count()]) }}@if ($course->is_live_online) · {{ __('Canlı online') }}@elseif ($s->venue) · {{ $s->venue }}@endif</p>
                <ul class="mt-2 space-y-1 border-l-2 border-brand-100 pl-3 text-sm">@foreach ($s->days as $d)<li><span class="font-medium">{{ $d->displayLabel($loop->iteration) }}</span> <span class="text-muted">· {{ $d->starts_at->format('H:i') }}–{{ $d->ends_at->format('H:i') }}</span></li>@endforeach</ul>
            @else
                <p class="text-sm text-muted">{{ $s->starts_at->format('H:i') }}–{{ $s->ends_at->format('H:i') }}@if ($course->is_live_online) · {{ __('Canlı online') }}@elseif ($s->venue) · {{ $s->venue }}@endif</p>
            @endif
        </div>
        <x-ui.price :amount="$s->effectivePrice()" />
        @if ($left === 0)
            <x-ui.badge tone="warning">{{ __('Kontenjan doldu') }}</x-ui.badge>
            @if ($s->waitlist_enabled)<form method="POST" action="{{ url('/etkinlikler/oturum/'.$s->id.'/bekleme-listesi') }}">@csrf<x-ui.button type="submit" variant="secondary" class="w-full">{{ __('Bekleme listesine katıl') }}</x-ui.button></form>@endif
        @else
            @if ($left !== null && $left <= 5)<x-ui.badge tone="accent">{{ __(':n yer kaldı', ['n' => $left]) }}</x-ui.badge>@endif
            <x-site.buy-button type="course_session" :id="$s->id" :label="$s->effectivePrice() === 0 ? __('Ücretsiz kaydol') : __('Sepete ekle')" />
        @endif
    </x-ui.card>
@empty
    <x-ui.empty :title="__('Planlanmış tarih yok')" :text="__('Yeni tarihler eklenince duyuracağız.')" />
@endforelse
