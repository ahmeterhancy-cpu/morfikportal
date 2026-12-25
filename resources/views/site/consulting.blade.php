@php($healing = $category === \App\Enums\ConsultingCategory::Healing)
@php($groups = $packages->groupBy(fn ($p) => (string) $p->subgroup))
@php($grouped = $groups->keys()->filter()->isNotEmpty())
<x-layouts.site :title="$category->label()" :description="$healing ? __('Mekan temizliği, prana, Theta Healing ve çakra analizi seansları.') : __('Bireysel danışmanlık paketleri.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[$category->label() => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ $category->label() }}</h1>
        @if (! $healing && ($img = seed_image('danismanlik')))<img src="{{ $img }}" alt="" loading="lazy" class="mt-6 h-48 w-full rounded-lg object-cover md:h-64">@endif
        <p class="mt-3 max-w-2xl text-muted">{{ $category->intro() }}</p>
        <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Hizmet türü') }}">
            @foreach (\App\Enums\ConsultingCategory::cases() as $c)
                <a href="{{ url($c->url()) }}" @class(['rounded-md border px-4 py-2 text-sm', 'border-brand bg-brand text-white' => $c === $category, 'border-line-strong hover:border-brand hover:text-brand' => $c !== $category]) @if ($c === $category) aria-current="page" @endif>{{ $c->label() }}</a>
            @endforeach
        </nav>
        @if ($grouped)
            <p class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                @foreach ($groups->keys()->filter() as $name)<a href="#{{ \Illuminate\Support\Str::slug($name) }}" class="text-brand underline underline-offset-4 hover:no-underline">{{ $name }}</a>@endforeach
            </p>
        @endif
        @forelse ($groups as $name => $items)
            <section @if ($name !== '') id="{{ \Illuminate\Support\Str::slug($name) }}" class="mt-12 scroll-mt-24" @else class="mt-8" @endif>
                @if ($name !== '')
                    <h2 class="border-b border-line pb-3 text-2xl">{{ $name }}</h2>
                @elseif ($grouped)
                    <h2 class="sr-only">{{ $category->label() }}</h2>
                @endif
                <div @class(['grid gap-5 md:grid-cols-2 lg:grid-cols-3', 'mt-6' => $name !== ''])>
                    @foreach ($items as $package)
                        <x-site.package-card :package="$package" :heading="$grouped ? 'h3' : 'h2'" />
                    @endforeach
                </div>
            </section>
        @empty
            <div class="mt-8"><x-ui.empty :title="__('Şu an satışta paket yok')" /></div>
        @endforelse
    </div>
</x-layouts.site>
