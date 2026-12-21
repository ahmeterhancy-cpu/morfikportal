<x-layouts.site :title="__('Ödeme')" :noindex="true">
    <div class="container-page py-10">
        <h1 class="text-3xl md:text-4xl">{{ __('Ödeme') }}</h1>
        @if (session('cart_error'))<x-ui.alert tone="danger" class="mt-4">{{ session('cart_error') }}</x-ui.alert>@endif
        <form method="POST" action="{{ url('/odeme') }}" class="mt-8 grid gap-8 lg:grid-cols-3">
            @csrf
            <div class="space-y-6 lg:col-span-2">
                <x-ui.card class="space-y-4">
                    <h2 class="text-xl">{{ __('Fatura bilgileri') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input name="billing_name" :label="__('Ad soyad / unvan')" :value="old('billing_name', $user->name)" required />
                        <x-ui.input name="billing_phone" type="tel" :label="__('Telefon')" :value="old('billing_phone', $user->phone)" required />
                    </div>
                    <x-ui.textarea name="billing_address" :label="__('Adres')" rows="2" />
                    <div class="grid gap-4 sm:grid-cols-2"><x-ui.input name="billing_tax_office" :label="__('Vergi dairesi (kurumsal)')" /><x-ui.input name="billing_tax_number" :label="__('Vergi no / TCKN (kurumsal)')" /></div>
                    <x-ui.textarea name="note" :label="__('Sipariş notu (isteğe bağlı)')" rows="2" />
                </x-ui.card>
                <x-ui.card class="space-y-3">
                    <h2 class="text-xl">{{ __('Ödeme yöntemi') }}</h2>
                    @if ($cardEnabled)<label class="flex items-start gap-3 rounded-md border border-line p-3"><input type="radio" name="method" value="card" class="mt-1" @checked(old('method', 'card') === 'card')><span><strong>{{ __('Kredi / banka kartı') }}</strong><br><span class="text-sm text-muted">{{ __('Güvenli ödeme sayfasına yönlendirilirsiniz.') }}</span></span></label>@endif
                    @if ($bankEnabled)<label class="flex items-start gap-3 rounded-md border border-line p-3"><input type="radio" name="method" value="bank_transfer" class="mt-1" @checked(old('method') === 'bank_transfer')><span><strong>{{ __('Havale / EFT') }}</strong><br><span class="text-sm text-muted">{{ __('Banka bilgileri bir sonraki adımda gösterilir; ödemeniz onaylanınca erişiminiz açılır.') }}</span></span></label>@endif
                    @error('method')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                </x-ui.card>
                <x-ui.checkbox name="terms"><a href="{{ url('/yasal/mesafeli-satis') }}" target="_blank" class="underline">{{ __('Mesafeli Satış Sözleşmesi') }}</a>{{ __(' ve ') }}<a href="{{ url('/yasal/on-bilgilendirme') }}" target="_blank" class="underline">{{ __('Ön Bilgilendirme Formu') }}</a>{{ __('’nu okudum, kabul ediyorum.') }}</x-ui.checkbox>
            </div>
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <x-ui.card class="space-y-3">
                    <h2 class="text-xl">{{ __('Özet') }}</h2>
                    <ul class="space-y-2 text-sm">@foreach ($summary->lines as $line)<li class="flex justify-between gap-3"><span>{{ $line['title'] }}</span><span class="shrink-0">{{ money($line['price']) }}</span></li>@endforeach</ul>
                    @if ($summary->discount > 0)<p class="flex justify-between text-sm text-success"><span>{{ __('Kupon') }}</span><span>−{{ money($summary->discount) }}</span></p>@endif
                    <p class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><span>{{ __('Toplam') }}</span><span>{{ money($summary->total) }}</span></p>
                    <x-ui.button type="submit" size="lg" class="w-full">{{ __('Siparişi tamamla') }}</x-ui.button>
                </x-ui.card>
            </aside>
        </form>
    </div>
</x-layouts.site>
