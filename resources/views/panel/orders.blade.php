<x-layouts.panel :title="__('Siparişlerim')">
    <h1 class="text-3xl">{{ __('Siparişlerim') }}</h1>
    <div class="mt-6 space-y-4">
        @forelse ($orders as $order)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="font-medium">{{ $order->number }} <span class="ml-2 text-sm text-muted">{{ tr_date($order->created_at) }}</span></p>
                    <x-ui.badge :tone="match($order->status->value) { 'paid' => 'success', 'pending' => 'warning', 'failed', 'cancelled' => 'danger', default => 'neutral' }">{{ $order->status->label() }}</x-ui.badge>
                </div>
                <ul class="mt-3 space-y-1 text-sm text-muted">@foreach ($order->items as $item)<li>{{ $item->title }}</li>@endforeach</ul>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="font-semibold">{{ money($order->total) }}</p>
                    @if ($order->status === \App\Enums\OrderStatus::Pending && $order->payment_method === \App\Enums\PaymentMethod::BankTransfer)<x-ui.button :href="url('/odeme/havale/'.$order->number)" size="sm" variant="secondary">{{ __('Havale bilgileri / dekont') }}</x-ui.button>@endif
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty :title="__('Henüz siparişiniz yok')" />
        @endforelse
        {{ $orders->links() }}
    </div>
</x-layouts.panel>
