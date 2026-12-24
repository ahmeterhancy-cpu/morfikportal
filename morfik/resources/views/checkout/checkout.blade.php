<x-layouts.site :title="__('Ödeme')" :noindex="true">
    <div class="container-page py-10">
        <h1 class="text-3xl md:text-4xl">{{ __('Ödeme') }}</h1>
        @if (session('cart_error'))<x-ui.alert tone="danger" class="mt-4">{{ session('cart_error') }}</x-ui.alert>@endif
        <form method="POST" action="{{ url('/odeme') }}" class="mt-8 grid gap-8 lg:grid-cols-3"
            x-data="{ region: @js(old('ship_region', $shippingTable ? 'kktc' : null)), table: @js($shippingTable), goods: {{ $summary->total }},
                fee() { if (! this.table || ! this.region) return 0; const r = this.table[this.region]; return r.free_over > 0 && this.goods >= r.free_over ? 0 : r.fee },
                tl(k) { return '₺' + (k / 100).toLocaleString('tr-TR', { minimumFractionDigits: k % 100 ? 2 : 0, maximumFractionDigits: 2 }) } }">
            @csrf
            <div class="space-y-6 lg:col-span-2">
                @if ($shippingTable)
                    <x-ui.card class="space-y-4">
                        <h2 class="text-xl">{{ __('Teslimat adresi') }}</h2>
                        <fieldset><legend class="mb-2 text-sm font-medium">{{ __('Teslimat bölgesi') }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach (\App\Services\Shop\Shipping::regions() as $code => $label)
                                    <label class="cursor-pointer"><input type="radio" name="ship_region" value="{{ $code }}" x-model="region" class="peer sr-only"><span class="block rounded-md border border-line-strong px-4 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ $label }}</span></label>
                                @endforeach
                            </div>
                            @error('ship_region')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                        </fieldset>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input name="ship_name" :label="__('Alıcı ad soyad')" :value="old('ship_name', $user->name)" required />
                            <x-ui.input name="ship_phone" type="tel" :label="__('Alıcı telefonu')" :value="old('ship_phone', $user->phone)" required />
                            <x-ui.input name="ship_city" :label="__('İl')" :value="old('ship_city')" required />
                            <x-ui.input name="ship_district" :label="__('İlçe')" :value="old('ship_district')" required />
                        </div>
                        <x-ui.textarea name="ship_address" :label="__('Açık adres')" rows="2" required>{{ old('ship_address') }}</x-ui.textarea>
                        <div class="w-40"><x-ui.input name="ship_postcode" :label="__('Posta kodu')" :value="old('ship_postcode')" /></div>
                        <p class="text-sm text-muted" x-show="table && region" x-text="table && region && table[region].free_over > 0 ? '{{ __('Bu bölgede') }} ' + tl(table[region].free_over) + ' {{ __('ve üzeri alışverişte kargo ücretsiz.') }}' : ''"></p>
                    </x-ui.card>
                @endif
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
                @if ($summary->total === 0 && ! $shippingTable)
                    {{-- Ücretsiz sipariş: ödeme adımı yok, onaylanınca erişim hemen açılır --}}
                    <x-ui.alert tone="success">{{ __('Bu sipariş ücretsiz; onayladığınızda erişiminiz hemen açılır.') }}</x-ui.alert>
                @else
                <x-ui.card class="space-y-3">
                    <h2 class="text-xl">{{ __('Ödeme yöntemi') }}</h2>
                    @if ($cardEnabled)<label class="flex items-start gap-3 rounded-md border border-line p-3"><input type="radio" name="method" value="card" class="mt-1" @checked(old('method', 'card') === 'card')><span><strong>{{ __('Kredi / banka kartı') }}</strong><br><span class="text-sm text-muted">{{ __('Güvenli ödeme sayfasına yönlendirilirsiniz.') }}</span></span></label>@endif
                    @if ($bankEnabled)<label class="flex items-start gap-3 rounded-md border border-line p-3"><input type="radio" name="method" value="bank_transfer" class="mt-1" @checked(old('method') === 'bank_transfer')><span><strong>{{ __('Havale / EFT') }}</strong><br><span class="text-sm text-muted">{{ __('Banka bilgileri bir sonraki adımda gösterilir; ödemeniz onaylanınca erişiminiz açılır.') }}</span></span></label>@endif
                    @error('method')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                </x-ui.card>
                @endif
                @if ($summary->hasDigital())
                    <x-ui.checkbox name="digital_consent">{{ __('Dijital içeriğin (indirilebilir dosya) ödemeden hemen sonra teslim edilmesini istiyorum; indirme ile cayma hakkımın sona ereceğini kabul ediyorum.') }}</x-ui.checkbox>
                    @error('digital_consent')<p class="-mt-4 text-sm text-danger">{{ $message }}</p>@enderror
                @endif
                <x-ui.checkbox name="terms"><a href="{{ url('/yasal/mesafeli-satis') }}" target="_blank" class="underline">{{ __('Mesafeli Satış Sözleşmesi') }}</a>{{ __(' ve ') }}<a href="{{ url('/yasal/on-bilgilendirme') }}" target="_blank" class="underline">{{ __('Ön Bilgilendirme Formu') }}</a>{{ __('’nu okudum, kabul ediyorum.') }}</x-ui.checkbox>
            </div>
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <x-ui.card class="space-y-3">
                    <h2 class="text-xl">{{ __('Özet') }}</h2>
                    <ul class="space-y-2 text-sm">@foreach ($summary->lines as $line)<li class="flex justify-between gap-3"><span>{{ $line['title'] }}@if ($line['quantity'] > 1) <span class="text-muted">× {{ $line['quantity'] }}</span>@endif @if ($line['member_discount'] ?? 0)<span class="text-brand">· {{ __('Üye indirimi %:n', ['n' => $line['member_discount']]) }}</span>@endif</span><span class="shrink-0">{{ money($line['price']) }}</span></li>@endforeach</ul>
                    @if ($summary->discount > 0)<p class="flex justify-between text-sm text-success"><span>{{ __('Kupon') }}</span><span>−{{ money($summary->discount) }}</span></p>@endif
                    @if ($shippingTable)<p class="flex justify-between text-sm"><span>{{ __('Kargo') }}</span><span x-text="region ? (fee() ? tl(fee()) : '{{ __('Ücretsiz') }}') : '{{ __('Bölge seçin') }}'"></span></p>@endif
                    <p class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><span>{{ __('Toplam') }}</span><span x-text="tl(goods + fee())">{{ money($summary->total) }}</span></p>
                    <x-ui.button type="submit" size="lg" class="w-full">{{ __('Siparişi tamamla') }}</x-ui.button>
                </x-ui.card>
            </aside>
        </form>
    </div>
</x-layouts.site>
