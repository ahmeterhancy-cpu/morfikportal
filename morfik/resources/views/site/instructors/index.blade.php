<x-layouts.site :title="__('Eğitmenler')" :description="__('Morfik Portal eğitmenleri: uzmanlıkları, biyografileri ve verdikleri eğitimler.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Eğitmenler') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Eğitmenler') }}</h1>
        <p class="mt-3 max-w-2xl text-lg text-muted">{{ __('Eğitimlerimizi alanında deneyimli uzmanlar veriyor. Tanışın, verdikleri eğitimlere göz atın.') }}</p>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($profiles as $p)
                <a href="{{ url('/egitmenler/'.$p->slug) }}" class="group block overflow-hidden rounded-lg border border-line bg-surface transition-shadow hover:shadow-md">
                    <x-site.avatar :profile="$p" class="aspect-[4/3] w-full text-5xl" />
                    <div class="p-5">
                        <h2 class="text-xl group-hover:text-brand">{{ $p->name }}</h2>
                        @if ($p->headline)<p class="mt-1 text-sm text-muted">{{ $p->headline }}</p>@endif
                        @if ($p->specialtyList())<p class="mt-3 flex flex-wrap gap-1.5">@foreach (array_slice($p->specialtyList(), 0, 3) as $s)<span class="rounded-md bg-brand-50 px-2 py-0.5 text-xs text-brand">{{ $s }}</span>@endforeach</p>@endif
                        <p class="mt-4 text-sm font-medium text-brand">{{ __(':n eğitim', ['n' => $p->courses_count]) }} →</p>
                    </div>
                </a>
            @empty
                <div class="col-span-full"><x-ui.empty :title="__('Eğitmenler yakında burada')" /></div>
            @endforelse
        </div>
    </div>
</x-layouts.site>
