<x-layouts.panel :title="__('Siparişlerim')">
    <h1 class="text-3xl">{{ __('Siparişlerim') }}</h1>
    <div class="mt-6 space-y-4">
        @forelse ($orders as $order)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="font-medium">{{ $order->number }} <span class="ml-2 text-sm text-muted">{{ tr_date($order->created_at) }}</span></p>
                    <x-ui.badge :tone="match($order->status->value) { 'paid' => 'success', 'pending' => 'warning', 'failed', 'cancelled' => 'danger', default => 'neutral' }">{{ $order->status->label() }}</x-ui.badge>
                </div>
                <ul class="mt-3 space-y-1 text-sm text-muted">@foreach ($order->items as $item)<li>{{ $item->title }}@if ($item->quantity > 1) × {{ $item->quantity }}@endif</li>@endforeach</ul>
                @if ($order->status === \App\Enums\OrderStatus::Paid && $order->shippingStatusLabel())
                    <div class="mt-3 rounded-md bg-brand-50 px-3 py-2 text-sm">
                        <p class="font-medium text-brand">{{ $order->shippingStatusLabel() }}</p>
                        @if ($order->tracking_number)<p>{{ $order->carrier }} · {{ __('Takip no') }}: <strong>{{ $order->tracking_number }}</strong>@if ($order->shipped_at) · {{ tr_date($order->shipped_at) }}@endif</p>@endif
                        <p class="text-muted">{{ $order->shippingAddressText() }}</p>
                    </div>
                @endif
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="font-semibold">{{ money($order->total) }}@if ($order->shipping_total) <span class="text-sm font-normal text-muted">({{ __('kargo dahil') }})</span>@endif</p>
                    @if ($order->status === \App\Enums\OrderStatus::Paid && feature('shop') && $order->items->contains('purchasable_type', 'product'))<a href="{{ url('/panel/dosyalarim') }}" class="text-sm text-brand underline">{{ __('Dosyalarım') }}</a>@endif
                    @if ($order->status === \App\Enums\OrderStatus::Pending && $order->payment_method === \App\Enums\PaymentMethod::BankTransfer)<x-ui.button :href="url('/odeme/havale/'.$order->number)" size="sm" variant="secondary">{{ __('Havale bilgileri / dekont') }}</x-ui.button>@endif
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty :title="__('Henüz siparişiniz yok')" />
        @endforelse
        {{ $orders->links() }}
    </div>
</x-layouts.panel>
