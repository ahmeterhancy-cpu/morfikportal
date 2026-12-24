@php($tabs = ['' => __('Tümü'), 'paid' => __('Ödendi'), 'pending' => __('Bekliyor'), 'cancelled' => __('İptal'), 'refunded' => __('İade')])
<x-layouts.panel :title="__('Siparişlerim')">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-3xl">{{ __('Siparişlerim') }}</h1>
        @if ($spent)<p class="text-sm text-muted">{{ __('Toplam ödenen: :a', ['a' => money($spent)]) }}</p>@endif
    </div>
    @if (array_sum($counts) > 0)
        <nav class="-mx-1 mt-5 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Durum') }}">
            @foreach ($tabs as $key => $label)
                @continue($key !== '' && empty($counts[$key]))
                <a href="{{ route('panel.orders', array_filter(['durum' => $key])) }}" @if ($status === $key) aria-current="page" @endif
                   @class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $status === $key, 'border-transparent text-muted hover:text-ink' => $status !== $key])>
                    {{ $label }}<span class="rounded-sm bg-paper px-1.5 text-xs tabular-nums text-muted">{{ $key === '' ? array_sum($counts) : $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
    @endif
    <div class="mt-6 space-y-4">
        @forelse ($orders as $order)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="font-medium"><a href="{{ route('panel.orders.show', $order->number) }}" class="text-brand hover:underline">{{ $order->number }}</a> <span class="ml-2 text-sm text-muted">{{ tr_date($order->created_at) }}</span></p>
                    <x-ui.badge :tone="$order->statusTone()">{{ $order->status->label() }}</x-ui.badge>
                </div>
                <ul class="mt-3 space-y-1 text-sm text-muted">@foreach ($order->items as $item)<li class="break-words">{{ $item->title }}@if ($item->quantity > 1) × {{ $item->quantity }}@endif</li>@endforeach</ul>
                @if ($order->status === \App\Enums\OrderStatus::Paid && $order->shippingStatusLabel())
                    <div class="mt-3 rounded-md bg-brand-50 px-3 py-2 text-sm">
                        <p class="font-medium text-brand">{{ $order->shippingStatusLabel() }}</p>
                        @if ($order->tracking_number)<p>{{ $order->carrier }} · {{ __('Takip no') }}: <strong>{{ $order->tracking_number }}</strong>@if ($order->shipped_at) · {{ tr_date($order->shipped_at) }}@endif</p>@endif
                        <p class="text-muted">{{ $order->shippingAddressText() }}</p>
                    </div>
                @endif
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="font-semibold">{{ money($order->total) }}@if ($order->shipping_total) <span class="text-sm font-normal text-muted">({{ __('kargo dahil') }})</span>@endif</p>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($order->status === \App\Enums\OrderStatus::Paid && feature('shop') && $order->items->contains('purchasable_type', 'product'))<a href="{{ url('/panel/dosyalarim') }}" class="text-sm text-brand underline">{{ __('Dosyalarım') }}</a>@endif
                        @if ($order->awaitsTransfer())<x-ui.button :href="url('/odeme/havale/'.$order->number)" size="sm" variant="secondary">{{ __('Havale bilgileri / dekont') }}</x-ui.button>@endif
                        <a href="{{ route('panel.orders.show', $order->number) }}" class="text-sm text-brand underline">{{ __('Ayrıntı') }}</a>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty :title="__('Henüz siparişiniz yok')" />
        @endforelse
        {{ $orders->links() }}
    </div>
</x-layouts.panel>
