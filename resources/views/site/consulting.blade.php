<x-layouts.site :title="__('Danışmanlık')" :description="__('Bireysel danışmanlık paketleri.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Danışmanlık') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Danışmanlık') }}</h1>
        @if ($img = seed_image('danismanlik'))<img src="{{ $img }}" alt="" loading="lazy" class="mt-6 h-48 w-full rounded-lg object-cover md:h-64">@endif
        <p class="mt-3 max-w-2xl text-muted">{{ __('Paketi satın alın, ardından panelinizden müsait bir saat seçerek randevunuzu oluşturun.') }}</p>
        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($packages as $package)
                <x-ui.card padding="p-0" class="flex flex-col overflow-hidden">
                    @if ($package->image_path)<img src="{{ upload_url($package->image_path) }}" alt="" loading="lazy" width="1200" height="800" class="aspect-[3/2] w-full object-cover">@endif
                    <div class="flex flex-1 flex-col p-5">
                        <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-brand"><x-layouts.icon :name="$package->cities() ? 'pin' : 'calendar'" class="size-3.5" />{{ $package->deliveryText() }}</p>
                        <h2 class="mt-2 text-xl">{{ $package->title }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ $package->sessions_count > 1 ? __(':n görüşme', ['n' => $package->sessions_count]) : __('Tek seans') }} · {{ __(':m dk', ['m' => $package->duration_minutes]) }} · {{ __(':d gün geçerli', ['d' => $package->validity_days]) }}</p>
                        @if ($package->description)<p class="mt-3 text-[0.95rem]">{{ $package->description }}</p>@endif
                        @if ($package->session_plan)
                            <ol class="mt-4 space-y-1.5 border-l-2 border-brand-100 pl-4 text-sm">
                                @foreach ($package->session_plan as $n => $step)<li><span class="font-medium text-brand">{{ __(':n. görüşme', ['n' => $n + 1]) }}</span> · {{ $step }}</li>@endforeach
                            </ol>
                        @endif
                        <div class="mt-auto space-y-3 pt-5"><x-ui.price :amount="$package->price" class="text-xl" /><x-site.buy-button type="consulting_package" :id="$package->id" /></div>
                    </div>
                </x-ui.card>
            @empty
                <div class="md:col-span-3"><x-ui.empty :title="__('Şu an satışta paket yok')" /></div>
            @endforelse
        </div>
    </div>
</x-layouts.site>
