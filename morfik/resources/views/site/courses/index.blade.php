<x-layouts.site :title="__('Eğitimler')" :description="__('Online ve yüz yüze eğitimleri keşfedin.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Eğitimler') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Eğitimler') }}</h1>

        <form method="GET" class="mt-6 grid gap-3 md:grid-cols-5">
            <div class="md:col-span-2"><x-ui.input name="q" :value="$filters['q']" placeholder="{{ __('Eğitim ara…') }}" aria-label="{{ __('Ara') }}" /></div>
            <x-ui.select name="tur" aria-label="{{ __('Biçim') }}" :value="$filters['tur']" :options="['online' => __('Online'), 'yuz-yuze' => __('Yüz yüze'), 'hibrit' => __('Hibrit')]" :placeholder="__('Tüm biçimler')" />
            <x-ui.select name="kategori" aria-label="{{ __('Kategori') }}" :options="$categories->pluck('name', 'slug')->all()" :value="$filters['kategori']" :placeholder="__('Tüm kategoriler')" />
            <x-ui.select name="sirala" aria-label="{{ __('Sırala') }}" :value="$filters['sirala']" :options="['yeni' => __('En yeni'), 'fiyat-artan' => __('Fiyat: düşükten yükseğe'), 'fiyat-azalan' => __('Fiyat: yüksekten düşüğe')]" />
            <div class="md:col-span-5 flex gap-2"><x-ui.button type="submit">{{ __('Filtrele') }}</x-ui.button>@if ($filters['q'] || $filters['kategori'] || $filters['tur'])<x-ui.button :href="url('/egitimler')" variant="ghost">{{ __('Temizle') }}</x-ui.button>@endif</div>
        </form>

        <div class="mt-8">
            @if ($courses->isEmpty())
                <x-ui.empty :title="__('Eğitim bulunamadı')" :text="__('Arama veya filtreyi değiştirip tekrar deneyin.')" />
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($courses as $course)<x-site.course-card :course="$course" />@endforeach</div>
                <div class="mt-8">{{ $courses->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.site>
