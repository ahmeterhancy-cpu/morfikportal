<x-layouts.site :title="__('Etkinlik takvimi')" :description="__('Yaklaşan yüz yüze atölyeler ve canlı online eğitimlerin takvimi.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Etkinlikler') => url('/etkinlikler'), __('Takvim') => null]" />
        <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
            <h1 class="text-3xl md:text-4xl">{{ __('Etkinlik takvimi') }}</h1>
            <x-ui.button :href="url('/etkinlikler')" variant="secondary" size="sm">{{ __('Liste görünümü') }}</x-ui.button>
        </div>
        <div class="mt-4 flex flex-wrap gap-4 text-sm text-muted">
            <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full bg-brand" aria-hidden="true"></span>{{ __('Yüz yüze') }}</span>
            <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full bg-accent" aria-hidden="true"></span>{{ __('Canlı online') }}</span>
        </div>
        <x-calendar.month class="mt-6" :month="$month" :items="$items" :base-url="url('/etkinlikler/takvim')" :min-month="now()" :empty-text="__('Yeni tarihler için bültene abone olabilirsiniz.')" />
    </div>
</x-layouts.site>
