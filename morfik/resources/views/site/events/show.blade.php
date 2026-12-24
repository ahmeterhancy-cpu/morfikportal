<x-layouts.site :title="$course->seo_title ?: $course->title" :description="$course->seo_description ?: $course->summary" :image="upload_url($course->cover_path)" :noindex="$preview ?? false">
    <x-slot:head>
        @foreach ($sessions->take(3) as $s)
            <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'Event', 'name' => $course->title, 'startDate' => $s->starts_at->toIso8601String(), 'endDate' => $s->ends_at->toIso8601String(), 'eventAttendanceMode' => $course->is_live_online ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode', 'location' => $course->is_live_online ? ['@type' => 'VirtualLocation', 'url' => url('/etkinlikler/'.$course->slug)] : ['@type' => 'Place', 'name' => $s->venue ?: ($course->location ?: 'KKTC'), 'address' => $s->venue ?: ($course->location ?: 'KKTC')], 'offers' => ['@type' => 'Offer', 'price' => number_format($s->effectivePrice() / 100, 2, '.', ''), 'priceCurrency' => 'TRY']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        @endforeach
    </x-slot:head>
    <div class="container-page py-10">
        @include('site.courses._preview-banner')
        <x-ui.breadcrumb :items="[__('Etkinlikler') => url('/etkinlikler'), $course->title => null]" />
        <div class="mt-6 grid gap-10 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @if ($course->is_live_online)<p class="mb-2 text-sm font-semibold uppercase tracking-wide text-brand">{{ __('Canlı online eğitim') }}</p>
                @elseif ($course->format)<p class="mb-2 text-sm font-semibold uppercase tracking-wide text-brand">{{ $course->format->label() }}</p>@endif
                <h1 class="text-3xl md:text-4xl">{{ $course->title }}</h1>
                <p class="mt-3 text-lg text-muted">{{ $course->summary }}</p>
                @include('site.courses._instructors')
                @unless ($preview ?? false)<div class="mt-4"><x-site.favorite-button :course="$course" labelled /></div>@endunless
                @include('site.courses._intro')
                @if ($course->description)<div class="prose-morfik mt-8">{!! $course->description !!}</div>@endif
                @if ($course->requirements)
                    <h2 class="mt-12 text-2xl">{{ __('Gereksinimler') }}</h2>
                    <ul class="mt-3 list-disc space-y-1.5 pl-4 text-[0.95rem]">@foreach ($course->requirements as $item)<li class="break-words">{{ $item }}</li>@endforeach</ul>
                @endif
                @if ($course->accommodation)
                    <h2 class="mt-12 text-2xl">{{ __('Konaklama') }}</h2>
                    <div class="mt-3 whitespace-pre-line break-words rounded-lg border border-line bg-surface p-4 text-[0.95rem]">{{ $course->accommodation }}</div>
                @endif
                @include('site.courses._faq')
            </div>
            <aside class="lg:sticky lg:top-24 lg:self-start space-y-4">
                @include('site.events._sessions', ['course' => $course, 'sessions' => $sessions])
            </aside>
        </div>
    </div>
</x-layouts.site>
