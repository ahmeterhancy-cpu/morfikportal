<x-layouts.site :title="__('Sipariş sonucu')" :noindex="true">
    <div class="container-page max-w-2xl py-10">
        @switch($order->status)
            @case(\App\Enums\OrderStatus::Paid)
                <x-ui.alert tone="success"><p class="font-medium">{{ __('Ödemeniz alındı. Teşekkürler!') }}</p></x-ui.alert>
                <p class="mt-4">{{ __('Sipariş no') }}: <strong>{{ $order->number }}</strong></p>
                <x-ui.button :href="url('/panel')" class="mt-6">{{ __('Panelime git') }}</x-ui.button>
                @break
            @case(\App\Enums\OrderStatus::Failed)
                <x-ui.alert tone="danger"><p class="font-medium">{{ __('Ödeme tamamlanamadı.') }}</p></x-ui.alert>
                <x-ui.button :href="url('/sepet')" class="mt-6">{{ __('Sepete dön') }}</x-ui.button>
                @break
            @default
                <x-ui.alert tone="info"><p class="font-medium">{{ __('Ödemeniz kontrol ediliyor.') }}</p><p class="mt-1">{{ __('Onaylandığında erişiminiz otomatik açılır ve e-posta ile bilgilendirilirsiniz.') }}</p></x-ui.alert>
                <p class="mt-4">{{ __('Sipariş no') }}: <strong>{{ $order->number }}</strong></p>
        @endswitch
    </div>
</x-layouts.site>
