@php($src = $c ?? $copy)
@php($percent = ($src?->type?->value ?? 'percent') === 'percent')
@php($scope = old('scope', $src?->scope?->value ?? 'all'))
@php($picked = array_map('intval', old('scope_ids', $src?->scope_ids ?? [])))
<x-layouts.admin :title="$c ? $c->code : __('Yeni kupon')" :subtitle="$c ? __('Kupon ayrıntısı ve kullanım geçmişi') : __('İndirim kodu oluştur')">
    <x-slot:actions>
        <span class="hidden sm:inline-flex"><x-ui.button :href="route('admin.coupons.index')" variant="ghost" size="sm">{{ __('Kuponlar') }}</x-ui.button></span>
        @if ($c)
            <form method="POST" action="{{ route('admin.coupons.duplicate', $c) }}">@csrf<x-ui.button type="submit" variant="secondary" size="sm">{{ __('Kopyala') }}</x-ui.button></form>
        @endif
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    @if ($c)
        <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat icon="receipt" :label="__('Ödenen sipariş')" :value="$stats['uses']" :note="$c->max_uses ? __(':u / :m kullanım', ['u' => $c->used_count, 'm' => $c->max_uses]) : null" />
            <x-admin.stat icon="users" :label="__('Farklı müşteri')" :value="$stats['users']" />
            <x-admin.stat icon="tag" :label="__('Verilen indirim')" :value="money($stats['discount'])" tone="accent" />
            <x-admin.stat icon="wallet" :label="__('Kuponlu ciro')" :value="money($stats['revenue'])" tone="success" />
        </div>
    @endif

    <form method="POST" action="{{ $c ? route('admin.coupons.update', $c) : route('admin.coupons.store') }}"
          x-data="{ type: @js(old('type', $src?->type?->value ?? 'percent')), scope: @js($scope), gen() { const a = 'ABCDEFGHJKLMNPRSTUVYZ23456789'; let s = ''; for (let i = 0; i < 8; i++) s += a[Math.floor(Math.random() * a.length)]; this.$refs.code.value = s; } }">
        @csrf @if ($c) @method('PUT') @endif

        <x-admin.section :title="__('Kod ve indirim')" icon="percent">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <x-ui.label for="coupon-code">{{ __('Kupon kodu') }}</x-ui.label>
                    <div class="flex gap-2">
                        <input id="coupon-code" name="code" x-ref="code" value="{{ old('code', $c?->code) }}" maxlength="40" required autocomplete="off" class="block h-11 w-full min-w-0 rounded-md border border-line-strong bg-surface px-3.5 font-mono text-base uppercase focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none">
                        <x-ui.button type="button" variant="secondary" x-on:click="gen()">{{ __('Üret') }}</x-ui.button>
                    </div>
                    @error('code')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
                <x-ui.select name="type" :label="__('Tür')" :value="old('type', $src?->type?->value ?? 'percent')" :options="\App\Enums\CouponType::options()" x-model="type" />
                <div>
                    <x-ui.label for="coupon-value"><span x-text="type === 'percent' ? @js(__('Yüzde (%)')) : @js(__('Tutar (₺)'))">{{ $percent ? __('Yüzde (%)') : __('Tutar (₺)') }}</span></x-ui.label>
                    <input id="coupon-value" name="value" inputmode="decimal" required value="{{ old('value', $src ? ($percent ? $src->value : \App\Support\Money::format($src->value, false)) : '') }}" class="block h-11 w-full rounded-md border bg-surface px-3.5 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none {{ $errors->has('value') ? 'border-danger' : 'border-line-strong' }}">
                    @error('value')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
                <x-ui.input name="min_amount" :label="__('En az sepet tutarı (₺)')" inputmode="decimal" :value="old('min_amount', $src && $src->min_amount ? \App\Support\Money::format($src->min_amount, false) : '')" />
            </div>
        </x-admin.section>

        <x-admin.section :title="__('Kapsam')" icon="layers">
            <div class="max-w-sm"><x-ui.select name="scope" :label="__('Hangi ürünlerde geçerli')" :value="$scope" :options="\App\Enums\CouponScope::options()" x-model="scope" /></div>
            @error('scope_ids')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
            <fieldset class="mt-4" x-show="scope === 'course'" @if ($scope !== 'course') style="display:none" @endif>
                <legend class="mb-2 text-sm font-medium">{{ __('Eğitimler') }}</legend>
                <div class="grid max-h-56 gap-1 overflow-auto rounded-md border border-line p-2 sm:grid-cols-2">
                    @forelse ($courses as $id => $t)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="scope_ids[]" value="{{ $id }}" class="size-4 rounded border-line-strong text-brand" :disabled="scope !== 'course'" @checked($scope === 'course' && in_array($id, $picked, true))> <span class="min-w-0 break-words">{{ $t }}</span></label>@empty<p class="text-sm text-muted">{{ __('Eğitim yok.') }}</p>@endforelse
                </div>
            </fieldset>
            <fieldset class="mt-4" x-show="scope === 'category'" @if ($scope !== 'category') style="display:none" @endif>
                <legend class="mb-2 text-sm font-medium">{{ __('Kategoriler') }}</legend>
                <div class="grid max-h-56 gap-1 overflow-auto rounded-md border border-line p-2 sm:grid-cols-2">
                    @forelse ($categories as $id => $t)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="scope_ids[]" value="{{ $id }}" class="size-4 rounded border-line-strong text-brand" :disabled="scope !== 'category'" @checked($scope === 'category' && in_array($id, $picked, true))> <span class="min-w-0 break-words">{{ $t }}</span></label>@empty<p class="text-sm text-muted">{{ __('Kategori yok.') }}</p>@endforelse
                </div>
            </fieldset>
        </x-admin.section>

        <x-admin.section :title="__('Limitler ve tarih')" icon="clock">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="max_uses" type="number" min="1" :label="__('Toplam kullanım limiti')" :value="old('max_uses', $src?->max_uses)" :placeholder="__('Sınırsız')" />
                <x-ui.input name="max_uses_per_user" type="number" min="1" :label="__('Kişi başı limit')" :value="old('max_uses_per_user', $src?->max_uses_per_user)" :placeholder="__('Sınırsız')" />
                <x-ui.input name="starts_at" type="datetime-local" :label="__('Başlangıç')" :value="old('starts_at', $src?->starts_at?->format('Y-m-d\TH:i'))" />
                <x-ui.input name="expires_at" type="datetime-local" :label="__('Bitiş')" :value="old('expires_at', $src?->expires_at?->format('Y-m-d\TH:i'))" />
            </div>
        </x-admin.section>

        <x-admin.section :title="__('Durum')" icon="toggle">
            <x-ui.switch name="is_active" :checked="$c ? $c->is_active : ! $copy">{{ __('Kupon aktif') }}</x-ui.switch>
            <div class="mt-2"><x-ui.input name="note" :label="__('İç not')" maxlength="255" :value="old('note', $src?->note)" :placeholder="__('Örn. Instagram kampanyası')" /></div>
        </x-admin.section>

        <div class="mt-6 flex flex-wrap gap-2"><x-ui.button type="submit">{{ $c ? __('Kaydet') : __('Kuponu oluştur') }}</x-ui.button></div>
    </form>

    @if ($c)
        <x-admin.section :title="__('Kullanım geçmişi')" icon="receipt" class="mt-10">
            <div class="mb-3 flex flex-wrap gap-2"><x-ui.button :href="route('admin.coupons.redemptions', $c)" variant="secondary" size="sm">{{ __('CSV indir') }}</x-ui.button><x-ui.button :href="route('admin.coupons.redemptions', [$c, 'format' => 'xlsx'])" variant="ghost" size="sm">{{ __('Excel') }}</x-ui.button></div>
            @if ($redemptions->isEmpty())
                <p class="text-sm text-muted">{{ __('Bu kupon henüz kullanılmadı.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-muted"><tr><th class="py-2 pr-3">{{ __('Tarih') }}</th><th class="py-2 pr-3">{{ __('Sipariş') }}</th><th class="py-2 pr-3">{{ __('Müşteri') }}</th><th class="py-2 pr-3 text-right">{{ __('İndirim') }}</th><th class="py-2 text-right">{{ __('Tutar') }}</th></tr></thead>
                        <tbody>
                            @foreach ($redemptions as $r)
                                <tr class="border-b border-line last:border-0">
                                    <td class="py-2 pr-3 whitespace-nowrap text-muted">{{ $r->created_at->format('d.m.Y H:i') }}</td>
                                    <td class="py-2 pr-3">@if ($r->order)<a href="{{ route('admin.orders.show', $r->order) }}" class="text-brand hover:underline">{{ $r->order->number }}</a>@endif</td>
                                    <td class="py-2 pr-3">{{ $r->user?->name }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums">−{{ money($r->amount) }}</td>
                                    <td class="py-2 text-right tabular-nums">{{ money($r->order?->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $redemptions->links() }}</div>
            @endif
        </x-admin.section>

        <form method="POST" action="{{ route('admin.coupons.destroy', $c) }}" class="mt-8" onsubmit="return confirm(@js(__('Kupon silinsin mi? Kullanılmışsa pasife alınır.')))">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Kuponu sil') }}</x-ui.button></form>
    @endif
</x-layouts.admin>
