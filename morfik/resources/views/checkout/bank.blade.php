<x-layouts.site :title="__('Havale / EFT')" :noindex="true">
    <div class="container-page max-w-3xl py-10">
        <h1 class="text-3xl">{{ __('Havale / EFT ile ödeme') }}</h1>
        @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
        @if ($order->status === \App\Enums\OrderStatus::Paid)<x-ui.alert tone="success" class="mt-4">{{ __('Ödemeniz onaylandı, erişiminiz açıldı.') }}</x-ui.alert>@endif
        <x-ui.card class="mt-6 space-y-4">
            <p>{{ __('Sipariş no') }}: <strong>{{ $order->number }}</strong> · {{ __('Tutar') }}: <strong>{{ money($order->total) }}</strong></p>
            <p class="text-sm text-muted">{{ __('Havale açıklamasına sipariş numarasını yazın.') }} @if ($order->expires_at){{ __('Ödeme :d tarihine kadar bekler.', ['d' => tr_date($order->expires_at)]) }}@endif</p>
            @forelse ($accounts as $account)
                <div class="rounded-md border border-line p-3 text-sm"><p class="font-medium">{{ $account['bank'] ?? '' }}</p><p>{{ $account['holder'] ?? '' }}</p><p class="font-mono">{{ $account['iban'] ?? '' }}</p></div>
            @empty
                <x-ui.alert tone="warning">{{ __('Banka bilgileri henüz tanımlanmadı. Lütfen bizimle iletişime geçin.') }}</x-ui.alert>
            @endforelse
        </x-ui.card>
        @if ($order->status === \App\Enums\OrderStatus::Pending)
            <x-ui.card class="mt-6">
                <h2 class="text-xl">{{ __('Dekont yükle') }}</h2>
                <form method="POST" action="{{ url('/odeme/havale/'.$order->number.'/dekont') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <div><input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required class="block w-full text-sm">@error('receipt')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror</div>
                    <x-ui.textarea name="note" :label="__('Not (isteğe bağlı)')" rows="2" />
                    <x-ui.button type="submit">{{ __('Gönder') }}</x-ui.button>
                </form>
                @if ($order->bankTransfers->isNotEmpty())<p class="mt-3 text-sm text-muted">{{ __(':n dekont gönderildi, onay bekleniyor.', ['n' => $order->bankTransfers->count()]) }}</p>@endif
            </x-ui.card>
        @endif
    </div>
</x-layouts.site>
