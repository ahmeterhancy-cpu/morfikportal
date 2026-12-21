<x-layouts.site :title="__('Etkinlikler')" :description="__('Yüz yüze eğitim ve atölyeler.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Etkinlikler') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Etkinlikler') }}</h1>
        @if ($img = seed_image('etkinlik'))<img src="{{ $img }}" alt="" loading="lazy" class="mt-6 h-48 w-full rounded-lg object-cover md:h-64">@endif
        <div class="mt-5 flex gap-2">
            <x-ui.button :href="url('/etkinlikler')" :variant="$past ? 'secondary' : 'primary'" size="sm">{{ __('Yaklaşan') }}</x-ui.button>
            <x-ui.button :href="url('/etkinlikler?gecmis=1')" :variant="$past ? 'primary' : 'secondary'" size="sm">{{ __('Geçmiş') }}</x-ui.button>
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
