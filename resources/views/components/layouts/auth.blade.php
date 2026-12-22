@props(['title' => null, 'heading' => null, 'subheading' => null, 'wide' => false])
<x-layouts.base :title="$title" :noindex="true">
    <div class="grid min-h-screen flex-1 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        {{-- Marka paneli (yalnız geniş ekran): fotoğraf + kısa değer önerisi --}}
        <aside class="relative isolate hidden overflow-hidden bg-ink text-white lg:block" aria-label="{{ __('Morfik Portal') }}">
            <img src="{{ upload_url('seed/atolye.jpg') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-70">
            <div class="absolute inset-0 -z-10 bg-ink/55"></div>
            <div class="sticky top-0 flex h-screen flex-col justify-between p-12">
                <a href="{{ url('/') }}" class="inline-flex w-fit rounded-md bg-white/95 px-4 py-2.5"><x-ui.logo class="h-9 w-auto" /></a>
                <div>
                    <p class="text-4xl font-semibold leading-tight xl:text-5xl">{{ setting('site.tagline', __('Kendine yeni bir kapı aç.')) }}</p>
                    <ul class="mt-8 space-y-4 text-lg text-white/90">
                        @foreach ([__('Uzman eğitmenlerden online kurslar'), __('Yüz yüze etkinlikler ve birebir danışmanlık'), __('Sertifikalar, biletler ve ilerlemeniz tek panelde')] as $point)
                            <li class="flex items-start gap-3"><svg class="mt-1 size-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 10.5l4 4 8-9"/></svg>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
                <p class="text-sm text-white/70">© {{ now()->year }} {{ setting('site.name', config('app.name')) }}</p>
            </div>
        </aside>

        <div class="flex flex-col px-5 py-8 sm:px-10">
            <div class="flex items-center justify-between">
                <a href="{{ url('/') }}" class="lg:invisible"><x-ui.logo /></a>
                <a href="{{ url('/') }}" class="text-sm text-muted hover:text-ink">← {{ __('Siteye dön') }}</a>
            </div>
            <main id="icerik" class="mx-auto flex w-full flex-1 flex-col justify-center py-10 {{ $wide ? 'max-w-lg' : 'max-w-md' }}">
                @if ($heading)<h1 class="text-3xl md:text-4xl">{{ $heading }}</h1>@endif
                @if ($subheading)<p class="mt-3 text-muted">{{ $subheading }}</p>@endif
                <div class="@if($heading) mt-8 @endif">{{ $slot }}</div>
            </main>
        </div>
    </div>
</x-layouts.base>
