@php($S = \App\Enums\OrderStatus::class)
<x-layouts.panel :title="__('Sipariş :n', ['n' => $order->number])">
    <a href="{{ route('panel.orders') }}" class="text-sm text-brand hover:underline">← {{ __('Siparişlerim') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl">{{ $order->number }}</h1>
        <x-ui.badge :tone="$order->statusTone()">{{ $order->status->label() }}</x-ui.badge>
    </div>
    <p class="mt-1 text-sm text-muted">{{ __('Sipariş tarihi: :d', ['d' => $order->created_at->format('d.m.Y H:i')]) }}@if ($order->paid_at) · {{ __('Ödeme: :d', ['d' => $order->paid_at->format('d.m.Y H:i')]) }}@endif</p>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mt-4">{{ session('error') }}</x-ui.alert>@endif

    @if ($order->awaitsTransfer())
        <x-ui.alert tone="warning" class="mt-4">{{ __('Havale/EFT ödemeniz bekleniyor.') }}@if ($order->expires_at) {{ __('Son ödeme: :d.', ['d' => $order->expires_at->format('d.m.Y H:i')]) }}@endif @if ($order->bankTransfers->whereNotNull('receipt_path')->isNotEmpty()) {{ __('Dekontunuz alındı, onay bekleniyor.') }}@endif</x-ui.alert>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <h2 class="text-lg">{{ __('Ürünler') }}</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3 py-2.5"><span class="min-w-0 break-words">{{ $item->title }}@if ($item->quantity > 1) <span class="text-muted">× {{ $item->quantity }}</span>@endif<span class="block text-xs text-muted">{{ \App\Services\Sales\SalesGroups::label($item->purchasable_type) }}</span></span><span class="shrink-0 tabular-nums">{{ money($item->total) }}</span></li>
                @endforeach
            </ul>
            <dl class="mt-2 space-y-1 border-t border-line pt-3 text-sm">
                <div class="flex justify-between"><dt class="text-muted">{{ __('Ara toplam') }}</dt><dd class="tabular-nums">{{ money($order->subtotal) }}</dd></div>
                @if ($order->discount_total)<div class="flex justify-between"><dt class="text-muted">{{ __('İndirim') }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif</dt><dd class="tabular-nums">−{{ money($order->discount_total) }}</dd></div>@endif
                @if ($order->needsShipping())<div class="flex justify-between"><dt class="text-muted">{{ __('Kargo') }}</dt><dd class="tabular-nums">{{ $order->shipping_total ? money($order->shipping_total) : __('Ücretsiz') }}</dd></div>@endif
                <div class="flex justify-between text-base font-semibold"><dt>{{ __('Toplam (KDV dahil)') }}</dt><dd class="tabular-nums">{{ money($order->total) }}</dd></div>
            </dl>
        </x-ui.card>

        <div class="space-y-4">
            <x-ui.card class="space-y-1 text-sm">
                <h2 class="text-lg">{{ __('Ödeme') }}</h2>
                <p>{{ $order->payment_method?->label() ?? __('Ücretsiz') }}</p>
                @if ($invoice?->number)<p class="text-muted">{{ __('Fatura no: :n', ['n' => $invoice->number]) }}@if ($invoice->issued_at) · {{ $invoice->issued_at->format('d.m.Y') }}@endif</p>@endif
                <p class="text-muted">{{ $order->billing['name'] ?? '' }}</p>
            </x-ui.card>
            @if ($order->needsShipping())
                <x-ui.card class="space-y-1 text-sm">
                    <h2 class="text-lg">{{ __('Teslimat') }}</h2>
                    @if ($order->shippingStatusLabel() && $order->status === $S::Paid)<p class="font-medium text-brand">{{ $order->shippingStatusLabel() }}</p>@endif
                    @if ($order->tracking_number)<p>{{ $order->carrier }} · {{ __('Takip no') }}: <strong>{{ $order->tracking_number }}</strong></p>@endif
                    <p class="text-muted">{{ $order->shippingAddressText() }}</p>
                </x-ui.card>
            @endif
            <div class="flex flex-col gap-2">
                <x-ui.button :href="route('panel.orders.pdf', $order->number)" variant="secondary">{{ __('Sipariş özetini indir (PDF)') }}</x-ui.button>
                @if ($order->awaitsTransfer())<x-ui.button :href="url('/odeme/havale/'.$order->number)">{{ __('Havale bilgileri / dekont') }}</x-ui.button>@endif
                @if ($order->status === $S::Paid && feature('shop') && $order->items->contains('purchasable_type', 'product'))<x-ui.button :href="url('/panel/dosyalarim')" variant="ghost">{{ __('Dosyalarım') }}</x-ui.button>@endif
                @if (in_array($order->status, [$S::Pending, $S::Failed], true))
                    <form method="POST" action="{{ route('panel.orders.cancel', $order->number) }}" onsubmit="return confirm(@js(__('Sipariş iptal edilsin mi?')))">@csrf<x-ui.button type="submit" variant="ghost" class="w-full">{{ __('Siparişi iptal et') }}</x-ui.button></form>
                @endif
            </div>
        </div>
    </div>
</x-layouts.panel>
