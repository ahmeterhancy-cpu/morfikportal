<x-layouts.admin :title="__('Sayfalar')">
    <div class="max-w-3xl space-y-2">
        @foreach ($pages->groupBy('kind') as $kind => $group)
            <h2 class="pt-4 text-lg">{{ $kind === 'legal' ? __('Yasal metinler') : __('Sayfalar') }}</h2>
            @foreach ($group as $p)<x-ui.card :href="route('admin.pages.edit', $p)" padding="p-3" class="flex items-center justify-between"><span class="font-medium">{{ $p->title }}</span><span class="flex items-center gap-2 text-sm text-muted">@if ($kind === 'legal')v{{ $p->version }}@endif<x-ui.badge :tone="$p->status === \App\Enums\PageStatus::Published ? 'success' : 'warning'">{{ $p->status->label() }}</x-ui.badge></span></x-ui.card>@endforeach
        @endforeach
        <p class="pt-4 text-sm text-muted">{{ __('KVKK ve Gizlilik yayımlanmadan kayıt, sözleşme/iade/ön bilgilendirme metinleri de yayımlanmadan ödeme kapalı kalır.') }}</p>
    </div>
</x-layouts.admin>
