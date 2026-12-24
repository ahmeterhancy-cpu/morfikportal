<x-layouts.panel :title="__('Aboneliğim')">
    <h1 class="text-3xl">{{ __('Aboneliğim') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mt-4">{{ session('error') }}</x-ui.alert>@endif
    <div class="mt-6 space-y-4">
        @if ($active)
            @php($total = max(1, $active->starts_at->diffInDays($active->ends_at)))
            @php($left = (int) ceil(now()->diffInDays($active->ends_at)))
            <x-ui.card class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2"><x-ui.badge tone="success">{{ __('Aktif') }}</x-ui.badge>@if ($active->cancelled_at)<x-ui.badge>{{ __('Yenilenmeyecek') }}</x-ui.badge>@endif</div>
                    <p class="text-sm text-muted">{{ __(':n gün kaldı', ['n' => $left]) }}</p>
                </div>
                <h2 class="text-xl">{{ $active->plan->name }}</h2>
                <x-ui.progress :value="round(100 - $left / $total * 100)" />
                <p class="text-sm text-muted">{{ tr_date($active->starts_at) }} – {{ tr_date($active->ends_at) }} · {{ __(':d tarihine kadar geçerli', ['d' => tr_date($active->ends_at)]) }}</p>
                @if ($active->plan->features)
                    <ul class="space-y-1 text-sm">@foreach ($active->plan->features as $f)<li class="flex gap-2"><x-layouts.icon name="check" class="mt-0.5 size-4 shrink-0 text-success" /><span>{{ $f }}</span></li>@endforeach</ul>
                @endif
                @if ($active->plan->member_discount)<p class="text-sm">{{ __('Üye indiriminiz: mağaza ürünleri ve online eğitimlerde %:p.', ['p' => $active->plan->member_discount]) }}</p>@endif
                <div class="flex flex-wrap items-center gap-4 border-t border-line pt-3">
                    <x-ui.button :href="url('/uyelik')" size="sm" variant="secondary">{{ __('Süreyi uzat') }}</x-ui.button>
                    @if ($active->cancelled_at)
                        <form method="POST" action="{{ route('panel.subscription.resume', $active) }}">@csrf<button class="text-sm text-brand underline">{{ __('İptalden vazgeç') }}</button></form>
                    @else
                        <form method="POST" action="{{ url('/panel/abonelik/'.$active->id.'/iptal') }}" onsubmit="return confirm(@js(__('Abonelik iptal edilsin mi? Süre sonuna kadar erişiminiz sürer.')))">@csrf<button class="text-sm text-danger underline">{{ __('Aboneliği iptal et') }}</button></form>
                    @endif
                </div>
            </x-ui.card>
        @else
            <x-ui.empty :title="__('Aktif aboneliğiniz yok')"><x-ui.button :href="url('/uyelik')">{{ __('Planları incele') }}</x-ui.button></x-ui.empty>
        @endif
        @if ($subscriptions->count() > ($active ? 1 : 0))
            <h2 class="pt-4 text-xl">{{ __('Abonelik geçmişi') }}</h2>
            @foreach ($subscriptions->reject(fn ($s) => $active && $s->id === $active->id) as $s)
                <x-ui.card padding="p-3" class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span>{{ $s->plan->name }} · {{ tr_date($s->starts_at) }} – {{ tr_date($s->ends_at) }}@if ($s->order) · <a href="{{ route('panel.orders.show', $s->order->number) }}" class="text-brand hover:underline">{{ $s->order->number }}</a>@endif</span>
                    <x-ui.badge>{{ $s->isActive() ? ($s->starts_at->isFuture() ? __('Sırada') : __('Aktif')) : ($s->ends_at->isPast() ? __('Süresi doldu') : $s->status->label()) }}</x-ui.badge>
                </x-ui.card>
            @endforeach
        @endif
    </div>
</x-layouts.panel>
