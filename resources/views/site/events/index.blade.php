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
            @if ($sessions->isEmpty())
                <x-ui.empty :title="$past ? __('Geçmiş etkinlik yok') : __('Yaklaşan etkinlik yok')" :text="__('Yeni tarihler için bültene abone olabilirsiniz.')" />
            @else
                <div class="grid gap-4 md:grid-cols-2">@foreach ($sessions as $session)<x-site.session-card :session="$session" />@endforeach</div>
                <div class="mt-8">{{ $sessions->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.site>
