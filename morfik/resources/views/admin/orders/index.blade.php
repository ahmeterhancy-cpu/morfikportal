<x-layouts.admin :title="__('Siparişler')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <form method="GET" class="grid gap-3 sm:grid-cols-6">
        <div class="sm:col-span-2"><x-ui.input name="q" :value="$f['q'] ?? ''" :placeholder="__('Sipariş no, ad, e-posta')" aria-label="{{ __('Ara') }}" /></div>
        <x-ui.select name="durum" aria-label="{{ __('Durum') }}" :value="$f['durum'] ?? ''" :options="\App\Enums\OrderStatus::options()" :placeholder="__('Tüm durumlar')" />
        <x-ui.select name="yontem" aria-label="{{ __('Yöntem') }}" :value="$f['yontem'] ?? ''" :options="\App\Enums\PaymentMethod::options()" :placeholder="__('Tüm yöntemler')" />
        <x-ui.input name="baslangic" type="date" :value="$f['baslangic'] ?? ''" aria-label="{{ __('Başlangıç') }}" /><x-ui.input name="bitis" type="date" :value="$f['bitis'] ?? ''" aria-label="{{ __('Bitiş') }}" />
        <div class="flex gap-2 sm:col-span-6"><x-ui.button type="submit" variant="secondary">{{ __('Filtrele') }}</x-ui.button><x-ui.button :href="route('admin.orders.export', $f)" variant="ghost">{{ __('CSV indir') }}</x-ui.button></div>
    </form>
    <div class="mt-6 overflow-x-auto rounded-lg border border-line bg-surface"><table class="w-full text-left text-sm"><thead class="border-b border-line bg-paper text-muted"><tr><th class="px-4 py-3">{{ __('Sipariş') }}</th><th class="px-4 py-3">{{ __('Müşteri') }}</th><th class="px-4 py-3">{{ __('Tutar') }}</th><th class="px-4 py-3">{{ __('Yöntem') }}</th><th class="px-4 py-3">{{ __('Durum') }}</th></tr></thead><tbody>
        @forelse ($orders as $o)<tr class="border-b border-line last:border-0 hover:bg-brand-50/40"><td class="px-4 py-3"><a href="{{ route('admin.orders.show', $o) }}" class="font-medium text-brand hover:underline">{{ $o->number }}</a><p class="text-xs text-muted">{{ $o->created_at->format('d.m.Y H:i') }}</p></td><td class="px-4 py-3">{{ $o->user->name }}</td><td class="px-4 py-3">{{ money($o->total) }}</td><td class="px-4 py-3">{{ $o->payment_method?->label() }}</td><td class="px-4 py-3"><x-ui.badge :tone="match($o->status->value) { 'paid' => 'success', 'pending' => 'warning', 'refunded' => 'neutral', default => 'danger' }">{{ $o->status->label() }}</x-ui.badge></td></tr>
        @empty<tr><td colspan="5" class="px-4 py-10 text-center text-muted">{{ __('Sipariş yok.') }}</td></tr>@endforelse</tbody></table></div>
    <div class="mt-6">{{ $orders->links() }}</div>
</x-layouts.admin>
