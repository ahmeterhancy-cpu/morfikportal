@php($prereq = $course->prerequisite_course_id ? \App\Models\Course::published()->whereIn('type', \App\Enums\CourseType::curriculumValues())->find($course->prerequisite_course_id) : null)
<x-layouts.site :title="$course->seo_title ?: $course->title" :description="$course->seo_description ?: $course->summary" :image="upload_url($course->cover_path)" :noindex="$preview ?? false">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode(array_filter(['@'.'context' => 'https://schema.org', '@type' => 'Course', 'name' => $course->title, 'description' => $course->summary, 'provider' => ['@type' => 'Organization', 'name' => setting('company.title', config('app.name'))], 'offers' => ['@type' => 'Offer', 'price' => number_format($course->price / 100, 2, '.', ''), 'priceCurrency' => 'TRY', 'availability' => 'https://schema.org/InStock'], 'aggregateRating' => $rating ? ['@type' => 'AggregateRating', 'ratingValue' => $rating, 'reviewCount' => $reviews->count()] : null]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    </x-slot:head>
    <div class="container-page py-10">
        @include('site.courses._preview-banner')
        @if (session('cart_error'))<x-ui.alert tone="danger" class="mb-6">{{ session('cart_error') }}</x-ui.alert>@endif
        <x-ui.breadcrumb :items="[__('Eğitimler') => url('/egitimler'), $course->title => null]" />
        <div class="mt-6 grid gap-10 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <p class="flex flex-wrap items-center gap-2">
                    @if ($course->isHybrid())<x-ui.badge tone="brand">{{ __('Hibrit') }}</x-ui.badge>@endif
                    @if ($course->category)<span class="text-sm font-medium text-accent">{{ $course->category->name }}</span>@endif
                </p>
                <h1 class="mt-1 text-3xl md:text-4xl">{{ $course->title }}</h1>
                <p class="mt-3 text-lg text-muted">{{ $course->summary }}</p>
                @unless ($preview ?? false)<div class="mt-4"><x-site.favorite-button :course="$course" labelled /></div>@endunless
                <p class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-muted">
                    @if ($rating)<span>★ {{ number_format($rating, 1, ',', '') }} ({{ $reviews->count() }})</span>@endif
                    @if ($course->instructor)@php($ip = $course->instructor->instructorProfile)@if ($ip?->is_public)<a href="{{ url('/egitmenler/'.$ip->slug) }}" class="underline hover:text-brand">{{ $course->instructor->name }}</a>@else<span>{{ $course->instructor->name }}</span>@endif @endif
                    <span>{{ __(':n ders', ['n' => $lessonCount]) }}</span>
                </p>
                @include('site.courses._intro')

                @if ($course->description)<div class="prose-morfik mt-8">{!! $course->description !!}</div>@endif

                @if ($course->requirements || $prereq)
                    <h2 class="mt-12 text-2xl">{{ __('Gereksinimler') }}</h2>
                    <ul class="mt-3 list-disc space-y-1.5 pl-4 text-[0.95rem]">
                        @if ($prereq)<li>{{ __('Ön koşul:') }} <a href="{{ $prereq->publicUrl() }}" class="text-brand underline">{{ $prereq->title }}</a></li>@endif
                        @foreach ($course->requirements ?? [] as $item)<li class="break-words">{{ $item }}</li>@endforeach
                    </ul>
                @endif

                <h2 class="mt-12 text-2xl">{{ __('Müfredat') }}</h2>
                <div class="mt-3 border-t border-line">
                    @foreach ($course->sections as $section)
                        <x-ui.accordion :title="$section->title" :open="$loop->first">
                            <ul class="space-y-2">@foreach ($section->lessons as $lesson)
                                <li class="flex items-center justify-between gap-3 text-sm">@if ($lesson->is_preview)<a href="{{ url('/egitimler/'.$course->slug.'/onizleme/'.$lesson->id) }}" class="text-brand underline">{{ $lesson->title }}</a><x-ui.badge tone="brand">{{ __('Önizleme') }}</x-ui.badge>@else<span>{{ $lesson->title }}</span>@endif</li>
                            @endforeach</ul>
                        </x-ui.accordion>
                    @endforeach
                </div>

                @include('site.courses._faq')

                @if (($ip ?? null)?->is_public)
                    <h2 class="mt-12 text-2xl">{{ __('Eğitmen') }}</h2>
                    <a href="{{ url('/egitmenler/'.$ip->slug) }}" class="mt-4 flex items-start gap-4 rounded-lg border border-line bg-surface p-4 hover:border-ink">
                        <x-site.avatar :profile="$ip" class="size-16 shrink-0 rounded-full" />
                        <span><b class="block text-lg">{{ $ip->name }}</b>@if ($ip->headline)<span class="block text-sm text-muted">{{ $ip->headline }}</span>@endif @if ($ip->bio)<span class="mt-2 block text-sm">{{ $ip->bioExcerpt(180) }}</span>@endif</span>
                    </a>
                @endif

                @if ($reviews->isNotEmpty())
                    <h2 class="mt-12 text-2xl">{{ __('Öğrenci yorumları') }}</h2>
                    <div class="mt-4 space-y-4">@foreach ($reviews as $review)
                        <x-ui.card><p class="text-accent">{{ str_repeat('★', $review->rating) }}</p><p class="mt-1">{{ $review->body }}</p><p class="mt-2 text-sm text-muted">{{ $review->user->name }}</p></x-ui.card>
                    @endforeach</div>
                @endif

                @if ($questions->isNotEmpty())
                    <h2 class="mt-12 text-2xl">{{ __('Soru-Cevap') }}</h2>
                    <div class="mt-4 space-y-4">@foreach ($questions as $q)
                        <x-ui.card><p class="font-medium">{{ $q->body }}</p><p class="text-xs text-muted">{{ $q->user->name }}</p>@foreach ($q->answers as $a)<div class="mt-3 border-l-2 border-brand pl-3 text-[0.95rem]">{{ $a->body }}<p class="text-xs text-muted">{{ $a->user->name }}</p></div>@endforeach</x-ui.card>
                    @endforeach</div>
                @endif
            </div>

            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                @if ($course->hasSessions())
                    {{-- Hibrit: tarih seçilerek alınır --}}
                    @if ($enrolled)<x-ui.button :href="url('/panel/egitimlerim/'.$course->slug.'/izle')" size="lg" class="w-full">{{ __('Eğitime git') }}</x-ui.button>@endif
                    @include('site.events._sessions', ['course' => $course, 'sessions' => $sessions])
                    <ul class="space-y-1.5 text-sm text-muted"><li>✓ {{ $course->accessLabel() }}</li>@if (feature('certificates') && $course->certificate_enabled)<li>✓ {{ __('Tamamlama sertifikası') }}</li>@endif</ul>
                @else
                    <x-ui.card class="space-y-4">
                        <x-ui.price :amount="$course->price" :old="$course->compare_price" class="text-2xl" />
                        @if ($enrolled)
                            <x-ui.button :href="url('/panel/egitimlerim/'.$course->slug.'/izle')" size="lg" class="w-full">{{ __('Eğitime git') }}</x-ui.button>
                        @elseif ($course->isFree())
                            <form method="POST" action="{{ url('/egitimler/'.$course->slug.'/kaydol') }}">@csrf<x-ui.button type="submit" size="lg" class="w-full">{{ __('Ücretsiz kaydol') }}</x-ui.button></form>
                        @else
                            <x-site.buy-button type="course" :id="$course->id" :label="__('Sepete ekle')" size="lg" />
                        @endif
                        <ul class="space-y-1.5 text-sm text-muted"><li>✓ {{ $course->accessLabel() }}</li>@if (feature('certificates') && $course->certificate_enabled)<li>✓ {{ __('Tamamlama sertifikası') }}</li>@endif @unless ($course->isFree())<li>✓ {{ __('Havale/EFT veya kart ile ödeme') }}</li>@endunless</ul>
                    </x-ui.card>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.site>
