<x-layouts.admin :title="__('Sayfalar')" :subtitle="__('Serbest sayfalar ve sürümlü yasal metinler')">
    <x-slot:actions><x-ui.button :href="route('admin.pages.create')" size="sm">{{ __('Yeni sayfa') }}</x-ui.button></x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="max-w-4xl space-y-8">
        @foreach ($pages->groupBy('kind')->sortKeysDesc() as $kind => $group)
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-muted">{{ $kind === 'legal' ? __('Yasal metinler') : __('Sayfalar') }}</h2>
                <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface">
                    @foreach ($group as $p)
                        <li class="flex flex-wrap items-center gap-3 p-3">
                            <span class="min-w-0 flex-1">
                                <a href="{{ route('admin.pages.edit', $p) }}" class="font-medium text-brand hover:underline">{{ $p->title }}</a>
                                <span class="block font-mono text-xs text-muted">{{ parse_url($p->publicUrl(), PHP_URL_PATH) }}</span>
                            </span>
                            @if ($kind === 'legal')<span class="text-sm tabular-nums text-muted">v{{ $p->version }}@if ($p->versions_count) · {{ __(':n sürüm arşivde', ['n' => $p->versions_count]) }}@endif</span>@endif
                            @if ($p->show_in_footer)<x-ui.badge tone="brand">{{ __('Alt bilgide') }}</x-ui.badge>@endif
                            <x-ui.badge :tone="$p->status === \App\Enums\PageStatus::Published ? 'success' : 'warning'">{{ $p->status->label() }}</x-ui.badge>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
        <p class="text-sm text-muted">{{ __('KVKK ve Gizlilik yayımlanmadan kayıt, sözleşme/iade/ön bilgilendirme metinleri de yayımlanmadan ödeme kapalı kalır.') }}</p>
    </div>
</x-layouts.admin>
