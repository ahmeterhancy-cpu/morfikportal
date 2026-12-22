<x-layouts.admin :title="$order->number">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    <div class="grid max-w-5xl gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <x-ui.card class="space-y-3"><div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-xl">{{ __('Kalemler') }}</h2><x-ui.badge :tone="match($order->status->value) { 'paid' => 'success', 'pending' => 'warning', 'refunded' => 'neutral', default => 'danger' }">{{ $order->status->label() }}</x-ui.badge></div>
                <ul class="divide-y divide-line text-sm">@foreach ($order->items as $i)<li class="flex justify-between gap-3 py-2"><span>{{ $i->title }}@if ($i->quantity > 1) <span class="text-muted">× {{ $i->quantity }}</span>@endif @if (($i->meta['overbooked'] ?? false))<x-ui.badge tone="warning">{{ __('Fazla satış') }}</x-ui.badge>@endif</span><span>{{ money($i->total) }}</span></li>@endforeach</ul>
                <dl class="space-y-1 border-t border-line pt-3 text-sm"><div class="flex justify-between"><dt class="text-muted">{{ __('Ara toplam') }}</dt><dd>{{ money($order->subtotal) }}</dd></div>@if ($order->discount_total)<div class="flex justify-between"><dt class="text-muted">{{ __('İndirim') }} ({{ $order->coupon_code }})</dt><dd>−{{ money($order->discount_total) }}</dd></div>@endif @if ($order->needsShipping())<div class="flex justify-between"><dt class="text-muted">{{ __('Kargo') }}</dt><dd>{{ $order->shipping_total ? money($order->shipping_total) : __('Ücretsiz') }}</dd></div>@endif<div class="flex justify-between text-base font-semibold"><dt>{{ __('Toplam') }}</dt><dd>{{ money($order->total) }}</dd></div></dl></x-ui.card>
            <x-ui.card class="space-y-2"><h2 class="text-xl">{{ __('Ödemeler') }}</h2>@forelse ($order->payments as $p)<p class="text-sm">{{ $p->provider }} · {{ $p->provider_reference }} · {{ money($p->amount) }} · {{ $p->status->label() }} · {{ $p->created_at->format('d.m.Y H:i') }}</p>@empty<p class="text-sm text-muted">{{ __('Ödeme kaydı yok.') }}</p>@endforelse</x-ui.card>
            @if ($order->bankTransfers->isNotEmpty())<x-ui.card class="space-y-2"><h2 class="text-xl">{{ __('Havale dekontları') }}</h2>@foreach ($order->bankTransfers as $t)<p class="flex flex-wrap items-center gap-3 text-sm">{{ $t->created_at->format('d.m.Y H:i') }} @if ($t->receipt_path)<a class="text-brand underline" href="{{ route('admin.orders.receipt', $t) }}">{{ __('Dekontu indir') }}</a>@endif @if ($t->note)<span class="text-muted">{{ $t->note }}</span>@endif @if ($t->approved_at)<x-ui.badge tone="success">{{ __('Onaylandı') }}</x-ui.badge>@elseif ($t->rejected_at)<x-ui.badge tone="danger">{{ __('Reddedildi') }}</x-ui.badge>@endif</p>@endforeach</x-ui.card>@endif
        </div>
        <aside class="space-y-5">
            <x-ui.card class="space-y-1 text-sm"><h2 class="text-lg">{{ __('Müşteri') }}</h2><a href="{{ route('admin.students.show', $order->user) }}" class="font-medium text-brand hover:underline">{{ $order->user->name }}</a><p>{{ $order->user->email }}</p><p>{{ $order->billing['phone'] ?? $order->user->phone }}</p>@if (! empty($order->billing['tax_number']))<p class="text-muted">{{ $order->billing['tax_office'] ?? '' }} {{ $order->billing['tax_number'] }}</p>@endif @if (! empty($order->billing['address']))<p class="text-muted">{{ $order->billing['address'] }}</p>@endif @if ($order->customer_note)<p class="border-t border-line pt-2 text-muted">{{ $order->customer_note }}</p>@endif</x-ui.card>
            @if ($order->needsShipping())
                <x-ui.card class="space-y-3 text-sm"><div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-lg">{{ __('Kargo') }}</h2>@if ($order->shippingStatusLabel())<x-ui.badge :tone="$order->shipping_status === 'shipped' ? 'success' : 'warning'">{{ $order->shippingStatusLabel() }}</x-ui.badge>@endif</div>
                    <p>{{ $order->shippingAddressText() }}</p>
                    @if ($order->status === \App\Enums\OrderStatus::Paid)
                        <form method="POST" action="{{ route('admin.orders.ship', $order) }}" class="space-y-2 border-t border-line pt-3">@csrf
                            <x-ui.input name="carrier" :label="__('Kargo firması')" :value="old('carrier', $order->carrier)" required />
                            <x-ui.input name="tracking_number" :label="__('Takip numarası')" :value="old('tracking_number', $order->tracking_number)" required />
                            <x-ui.button type="submit" size="sm" class="w-full">{{ $order->shipping_status === 'shipped' ? __('Kargo bilgisini güncelle') : __('Kargoya verildi, müşteriye bildir') }}</x-ui.button>
                        </form>
                    @else<p class="text-muted">{{ __('Ödeme onaylanınca kargo bilgisi girilebilir.') }}</p>@endif
                </x-ui.card>
            @endif
            <x-ui.card class="space-y-3"><h2 class="text-lg">{{ __('İşlemler') }}</h2>
                @if ($order->status === \App\Enums\OrderStatus::Pending && $order->payment_method === \App\Enums\PaymentMethod::BankTransfer)
                    <form method="POST" action="{{ route('admin.orders.approve', $order) }}" onsubmit="return confirm('{{ __('Havale alındı olarak onaylansın mı?') }}')">@csrf<x-ui.button type="submit" class="w-full">{{ __('Havaleyi onayla') }}</x-ui.button></form>
                    <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="space-y-2">@csrf<x-ui.input name="note" :placeholder="__('Ret nedeni')" aria-label="{{ __('Ret nedeni') }}" /><x-ui.button type="submit" variant="secondary" class="w-full">{{ __('Reddet ve iptal et') }}</x-ui.button></form>
                @endif
                @if (in_array($order->status, [\App\Enums\OrderStatus::Pending, \App\Enums\OrderStatus::Failed], true))<form method="POST" action="{{ route('admin.orders.cancel', $order) }}">@csrf<x-ui.button type="submit" variant="ghost" class="w-full">{{ __('Siparişi iptal et') }}</x-ui.button></form>@endif
                @if ($order->status === \App\Enums\OrderStatus::Paid)<form method="POST" action="{{ route('admin.orders.refund', $order) }}" onsubmit="return confirm('{{ __('Sipariş iade edilsin ve erişimler/biletler geri alınsın mı?') }}')">@csrf<x-ui.button type="submit" variant="danger" class="w-full">{{ __('İade et ve teslimatı geri al') }}</x-ui.button></form>@endif
                @if (in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Refunded], true))<p class="text-sm text-muted">{{ __('Bu sipariş için işlem yok.') }}</p>@endif
            </x-ui.card>
        </aside>
    </div>
</x-layouts.admin>
