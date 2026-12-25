<x-layouts.site :title="__('Etkinlikler')" :description="__('Yüz yüze atölyeler ve canlı online eğitimler.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Etkinlikler') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Etkinlikler') }}</h1>
        @if ($img = seed_image('etkinlik'))<img src="{{ $img }}" alt="" loading="lazy" class="mt-6 h-48 w-full rounded-lg object-cover md:h-64">@endif
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <nav class="flex flex-wrap gap-2" aria-label="{{ __('Etkinlik biçimi') }}">
                @foreach ([null => __('Tümü'), 'online' => __('Canlı online eğitimler'), 'yuz-yuze' => __('Yüz yüze')] as $key => $label)
                    <a href="{{ url('/etkinlikler').'?'.http_build_query(array_filter(['bicim' => $key, 'gecmis' => $past ? 1 : null])) }}" @class(['rounded-md border px-4 py-2 text-sm', 'border-brand bg-brand text-white' => $format === ($key ?: null), 'border-line-strong hover:border-brand hover:text-brand' => $format !== ($key ?: null)]) @if ($format === ($key ?: null)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="url('/etkinlikler/takvim')" variant="ghost" size="sm"><x-layouts.icon name="calendar" class="size-4" />{{ __('Takvim') }}</x-ui.button>
                <x-ui.button :href="url('/etkinlikler').($format ? '?bicim='.$format : '')" :variant="$past ? 'secondary' : 'primary'" size="sm">{{ __('Yaklaşan') }}</x-ui.button>
                <x-ui.button :href="url('/etkinlikler?'.http_build_query(array_filter(['bicim' => $format, 'gecmis' => 1])))" :variant="$past ? 'primary' : 'secondary'" size="sm">{{ __('Geçmiş') }}</x-ui.button>
            </div>
        </div>
        <div class="mt-8">
            @if ($sessions->isEmpty() && $undated->isEmpty())
                <x-ui.empty :title="$past ? __('Geçmiş etkinlik yok') : __('Yaklaşan etkinlik yok')" :text="__('Yeni tarihler için bültene abone olabilirsiniz.')" />
            @else
                @if ($sessions->isNotEmpty())
                    <div class="grid gap-4 md:grid-cols-2">@foreach ($sessions as $session)<x-site.session-card :session="$session" />@endforeach</div>
                    <div class="mt-8">{{ $sessions->links() }}</div>
                @endif
                @if ($undated->isNotEmpty())
                    <section @class(['mt-12' => $sessions->isNotEmpty()]) aria-labelledby="yakinda-baslik">
                        <h2 id="yakinda-baslik" class="text-2xl">{{ __('Tarihi yakında') }}</h2>
                        <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($undated as $course)
                                <x-ui.card :href="url('/etkinlikler/'.$course->slug)" padding="p-0" class="flex h-full flex-col overflow-hidden">
                                    <x-site.cover :course="$course" ratio="aspect-[16/9]" />
                                    <div class="flex flex-1 flex-col p-5">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-brand">{{ $course->is_live_online ? __('Canlı online') : __('Yüz yüze') }}@if ($course->category) · {{ $course->category->name }}@endif</p>
                                        <h3 class="mt-2 text-lg">{{ $course->title }}</h3>
                                        @if ($course->summary)<p class="mt-2 line-clamp-2 text-sm text-muted">{{ $course->summary }}</p>@endif
                                        <p class="mt-auto pt-4 text-sm font-medium">{{ __('Yeni tarihler eklenince duyuracağız') }}</p>
                                    </div>
                                </x-ui.card>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endif
        </div>
    </div>
</x-layouts.site>
