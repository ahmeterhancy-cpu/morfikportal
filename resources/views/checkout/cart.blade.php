<x-layouts.site :title="__('Sepet')" :noindex="true">
    <div class="container-page py-10">
        <h1 class="text-3xl md:text-4xl">{{ __('Sepetim') }}</h1>
        @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
        @if (session('cart_error'))<x-ui.alert tone="danger" class="mt-4">{{ session('cart_error') }}</x-ui.alert>@endif

        @if ($summary->lines->isEmpty())
            <div class="mt-8"><x-ui.empty :title="__('Sepetiniz boş')" :text="__('Eğitimleri inceleyip sepete ekleyebilirsiniz.')"><x-ui.button :href="url('/egitimler')">{{ __('Eğitimlere git') }}</x-ui.button></x-ui.empty></div>
        @else
            <div class="mt-8 grid gap-8 lg:grid-cols-3">
                <div class="space-y-3 lg:col-span-2">
                    @foreach ($summary->lines as $line)
                        <x-ui.card class="flex items-center justify-between gap-4">
                            <div class="min-w-0"><p class="font-medium">{{ $line['title'] }}</p>
                                @if ($line['member_discount'] ?? 0)<p class="text-sm font-medium text-brand">{{ __('Üye indirimi %:n', ['n' => $line['member_discount']]) }} · <s class="font-normal text-muted">{{ money($line['list_unit'] * $line['quantity']) }}</s></p>@endif
                                @if ($line['model'] instanceof \App\Models\Product)<p class="text-sm text-muted">{{ $line['model']->isPhysical() ? __('Kargoyla gönderilir') : __('Ödemeden sonra panelden indirilir') }}@if ($line['quantity'] > 1) · {{ money($line['unit']) }} × {{ $line['quantity'] }}@endif</p>@endif
                            </div>
                            <div class="flex shrink-0 items-center gap-4">
                                @if ($line['model'] instanceof \App\Models\Product && $line['model']->isPhysical())
                                    <form method="POST" action="{{ url('/sepet/'.$line['item']->id) }}">@csrf @method('PATCH')
                                        <label class="sr-only" for="qty-{{ $line['item']->id }}">{{ __('Adet') }}</label>
                                        <select id="qty-{{ $line['item']->id }}" name="quantity" onchange="this.form.submit()" class="h-9 rounded-md border border-line-strong bg-surface px-2 text-sm">
                                            @foreach (range(1, max(1, min(\App\Services\Cart\CartManager::MAX_QUANTITY, max($line['quantity'], (int) $line['model']->stock)))) as $n)<option value="{{ $n }}" @selected($n === $line['quantity'])>{{ $n }}</option>@endforeach
                                        </select>
                                    </form>
                                @endif
                                <span class="font-semibold">{{ money($line['price']) }}</span>
                                <form method="POST" action="{{ url('/sepet/'.$line['item']->id) }}">@csrf @method('DELETE')<button class="text-sm text-muted hover:text-danger" aria-label="{{ __('Sepetten çıkar') }}">{{ __('Çıkar') }}</button></form>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
                <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                    <x-ui.card class="space-y-4">
                        <form method="POST" action="{{ url('/sepet/kupon') }}" class="flex gap-2">
                            @csrf
                            <div class="flex-1"><x-ui.input name="code" :placeholder="__('Kupon kodu')" aria-label="{{ __('Kupon kodu') }}" /></div>
                            <x-ui.button type="submit" variant="secondary">{{ __('Uygula') }}</x-ui.button>
                        </form>
                        <dl class="space-y-2 text-[0.95rem]">
                            <div class="flex justify-between"><dt class="text-muted">{{ __('Ara toplam') }}</dt><dd>{{ money($summary->subtotal) }}</dd></div>
                            @if ($summary->discount > 0)
                                <div class="flex justify-between text-success"><dt>{{ __('Kupon') }} ({{ $summary->coupon?->code }})</dt><dd>−{{ money($summary->discount) }}</dd></div>
                            @endif
                            <div class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><dt>{{ __('Toplam') }}</dt><dd>{{ money($summary->total) }}</dd></div>
                        </dl>
                        @if ($summary->hasPhysical())<p class="text-sm text-muted">{{ __('Kargo ücreti ödeme adımında teslimat bölgesine göre eklenir.') }}</p>@endif
                        @if ($summary->discount > 0)
                            <form method="POST" action="{{ url('/sepet/kupon') }}">@csrf<input type="hidden" name="remove" value="1"><button class="text-sm text-muted underline">{{ __('Kuponu kaldır') }}</button></form>
                        @endif
                        @if (! $checkoutOpen)<x-ui.alert tone="warning">{{ __('Satın alma şu an kapalı: yasal metinler henüz yayımlanmadı.') }}</x-ui.alert>
                        @else<x-ui.button :href="auth()->check() ? url('/odeme') : url('/giris')" size="lg" class="w-full">{{ auth()->check() ? __('Ödemeye geç') : __('Giriş yapıp devam et') }}</x-ui.button>@endif
                    </x-ui.card>
                </aside>
            </div>
        @endif
    </div>
</x-layouts.site>
