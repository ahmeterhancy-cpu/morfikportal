<x-layouts.site :title="__('Sahte ödeme (yerel)')" :noindex="true">
    <div class="container-page max-w-lg py-10">
        <x-ui.alert tone="warning">{{ __('Bu ekran yalnızca yerel geliştirme içindir (PAYMENT_DRIVER=fake).') }}</x-ui.alert>
        <x-ui.card class="mt-6 space-y-4">
            <p>{{ __('Sipariş') }}: <strong>{{ $order->number }}</strong> · <strong>{{ money($order->total) }}</strong></p>
            @foreach (['success' => __('Ödemeyi başarılı say'), 'failed' => __('Ödemeyi başarısız say')] as $status => $label)
                <form method="POST" action="{{ url('/odeme/bildirim') }}" x-data x-on:submit.prevent="fetch($el.action, {method:'POST', body:new FormData($el)}).then(() => location.href='{{ url('/odeme/sonuc/'.$order->number) }}')">
                    <input type="hidden" name="order_number" value="{{ $order->number }}"><input type="hidden" name="reference" value="{{ $reference }}">
                    <input type="hidden" name="amount" value="{{ $order->total }}"><input type="hidden" name="status" value="{{ $status }}"><input type="hidden" name="hash" value="{{ $hashes[$status] }}">
                    <x-ui.button type="submit" :variant="$status === 'success' ? 'primary' : 'secondary'" class="w-full">{{ $label }}</x-ui.button>
                </form>
            @endforeach
        </x-ui.card>
    </div>
</x-layouts.site>
