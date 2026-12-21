<x-layouts.site :title="__('Danışmanlık')" :description="__('Bireysel danışmanlık paketleri.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Danışmanlık') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Danışmanlık') }}</h1>
        @if ($img = seed_image('danismanlik'))<img src="{{ $img }}" alt="" loading="lazy" class="mt-6 h-48 w-full rounded-lg object-cover md:h-64">@endif
        <p class="mt-3 max-w-2xl text-muted">{{ __('Paketi satın alın, ardından panelinizden müsait bir saat seçerek randevunuzu oluşturun.') }}</p>
        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($packages as $package)
                <x-ui.card class="flex flex-col">
                    <h2 class="text-xl">{{ $package->title }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __(':n görüşme · :m dk', ['n' => $package->sessions_count, 'm' => $package->duration_minutes]) }} · {{ __(':d gün geçerli', ['d' => $package->validity_days]) }}</p>
                    @if ($package->description)<p class="mt-3 text-[0.95rem]">{{ $package->description }}</p>@endif
                    <div class="mt-auto space-y-3 pt-5"><x-ui.price :amount="$package->price" class="text-xl" /><x-site.buy-button type="consulting_package" :id="$package->id" /></div>
                </x-ui.card>
            @empty
                <div class="md:col-span-3"><x-ui.empty :title="__('Şu an satışta paket yok')" /></div>
            @endforelse
        </div>
    </div>
</x-layouts.site>
