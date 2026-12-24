<x-layouts.site :title="$course->seo_title ?: $course->title" :description="$course->seo_description ?: $course->summary" :image="upload_url($course->cover_path)">
    <x-slot:head>
        @foreach ($sessions->take(3) as $s)
            <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'Event', 'name' => $course->title, 'startDate' => $s->starts_at->toIso8601String(), 'endDate' => $s->ends_at->toIso8601String(), 'eventAttendanceMode' => $course->is_live_online ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode', 'location' => $course->is_live_online ? ['@type' => 'VirtualLocation', 'url' => url('/etkinlikler/'.$course->slug)] : ['@type' => 'Place', 'name' => $s->venue ?: ($course->location ?: 'KKTC'), 'address' => $s->venue ?: ($course->location ?: 'KKTC')], 'offers' => ['@type' => 'Offer', 'price' => number_format($s->effectivePrice() / 100, 2, '.', ''), 'priceCurrency' => 'TRY']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        @endforeach
    </x-slot:head>
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Etkinlikler') => url('/etkinlikler'), $course->title => null]" />
        <div class="mt-6 grid gap-10 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @if ($course->is_live_online)<p class="mb-2 text-sm font-semibold uppercase tracking-wide text-brand">{{ __('Canlı online eğitim') }}</p>@endif
                <h1 class="text-3xl md:text-4xl">{{ $course->title }}</h1>
                <p class="mt-3 text-lg text-muted">{{ $course->summary }}</p>
                @include('site.courses._intro')
                @if ($course->description)<div class="prose-morfik mt-8">{!! $course->description !!}</div>@endif
                @if ($course->requirements)
                    <h2 class="mt-12 text-2xl">{{ __('Gereksinimler') }}</h2>
                    <ul class="mt-3 list-disc space-y-1.5 pl-4 text-[0.95rem]">@foreach ($course->requirements as $item)<li class="break-words">{{ $item }}</li>@endforeach</ul>
                @endif
                @include('site.courses._faq')
            </div>
            <aside class="lg:sticky lg:top-24 lg:self-start space-y-4">
                <div class="flex items-center justify-between gap-3"><h2 class="text-xl">{{ __('Tarih seçin') }}</h2><a href="{{ url('/etkinlikler/takvim') }}" class="text-sm text-brand underline">{{ __('Takvim') }}</a></div>
                @if ($course->is_live_online)<p class="text-sm text-muted">{{ __('Eğitim canlı olarak online yapılır. Katılım bağlantısı, başlamadan kısa süre önce Panelim › Biletlerim\'de görünür.') }}</p>@endif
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
                            <x-site.buy-button type="course_session" :id="$s->id" :label="__('Sepete ekle')" />
                        @endif
                    </x-ui.card>
                @empty
                    <x-ui.empty :title="__('Planlanmış tarih yok')" :text="__('Yeni tarihler eklenince duyuracağız.')" />
                @endforelse
            </aside>
        </div>
    </div>
</x-layouts.site>
