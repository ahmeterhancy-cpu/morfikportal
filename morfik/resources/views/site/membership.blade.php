<x-layouts.site :title="__('Üyelik')" :description="__('Abonelik planları.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Üyelik') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Üyelik planları') }}</h1>
        <div class="mt-8 grid gap-5 md:grid-cols-2">
            @forelse ($plans as $plan)
                <x-ui.card class="flex flex-col">
                    <h2 class="text-xl">{{ $plan->name }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ $plan->period->label() }}</p>
                    @if ($plan->description)<p class="mt-3 text-[0.95rem]">{{ $plan->description }}</p>@endif
                    <ul class="mt-4 space-y-2 text-[0.95rem]">
                        @foreach ($plan->features ?? [] as $f)<li class="flex gap-2"><span class="text-brand" aria-hidden="true">✓</span><span>{{ $f }}</span></li>@endforeach
                        @if ($plan->includes_all_courses)<li class="flex gap-2"><span class="text-brand" aria-hidden="true">✓</span><span>{{ __('Tüm online eğitimlere erişim') }}</span></li>
                        @else @foreach ($plan->courses as $c)<li class="flex gap-2"><span class="text-brand" aria-hidden="true">✓</span><span>{{ $c->title }}</span></li>@endforeach @endif
                    </ul>
                    <div class="mt-auto space-y-3 pt-5"><x-ui.price :amount="$plan->price" class="text-xl" /><x-site.buy-button type="subscription_plan" :id="$plan->id" :label="__('Abone ol')" /></div>
                </x-ui.card>
            @empty
                <div class="md:col-span-2"><x-ui.empty :title="__('Şu an aktif plan yok')" /></div>
            @endforelse
        </div>
    </div>
</x-layouts.site>
