<x-layouts.admin :title="__('Kazançlarım')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="grid max-w-4xl gap-4 sm:grid-cols-3">
        @foreach ([[__('Ödenebilir'), $payable], [__('Bekleyen (iade süresi dolmadı)'), $held], [__('Bugüne kadar ödenen'), $paid]] as [$label, $amount])
            <x-ui.card padding="p-4"><p class="text-sm text-muted">{{ $label }}</p><p class="mt-1 text-2xl font-semibold">{{ money($amount) }}</p></x-ui.card>
        @endforeach
    </div>
    <p class="mt-3 max-w-4xl text-sm text-muted">{{ __('Payınız, satıştan :n gün sonra (iade süresi dolunca) ödenebilir olur. Ödemeler havale/EFT ile yapılır; iade edilen satışların payı geri alınır.', ['n' => $holdDays]) }}</p>

    <x-ui.card class="mt-6 max-w-4xl space-y-4"><h2 class="text-lg">{{ __('Ödeme bilgileri') }}</h2>
        <form method="POST" action="{{ route('admin.earnings.mine.update') }}" class="grid gap-4 sm:grid-cols-2">@csrf @method('PUT')
            <x-ui.input name="payout_iban" :label="__('IBAN')" :value="old('payout_iban', $user->payout_iban)" placeholder="TR00 0000 0000 0000 0000 0000 00" autocomplete="off" />
            <x-ui.input name="payout_holder" :label="__('Hesap sahibi')" :value="old('payout_holder', $user->payout_holder)" />
            <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button></div>
        </form></x-ui.card>

    <h2 class="mt-8 text-lg">{{ __('Kazanç hareketleri') }}</h2>
    <div class="mt-3 max-w-4xl overflow-x-auto rounded-lg border border-line bg-surface"><table class="w-full text-sm">
        <thead class="bg-line/40 text-left"><tr><th class="p-3">{{ __('Tarih') }}</th><th class="p-3">{{ __('Kalem') }}</th><th class="p-3">{{ __('Durum') }}</th><th class="p-3 text-right">{{ __('Tutar') }}</th></tr></thead>
        <tbody>@forelse ($lines as $e)<tr class="border-t border-line"><td class="p-3">{{ $e->created_at->format('d.m.Y') }}</td><td class="p-3">{{ $e->kind === 'adjustment' ? __('İade düzeltmesi') : ($e->kind === 'subscription' ? __('Abonelik havuzu') : ($e->course?->title ?? $e->orderItem?->title)) }}</td><td class="p-3">{{ ['open' => $e->available_at > now() ? __('Bekliyor') : __('Ödenebilir'), 'paid' => __('Ödendi'), 'reversed' => __('İade, geri alındı')][$e->status] ?? $e->status }}</td><td class="p-3 text-right">{{ money($e->amount) }}</td></tr>@empty<tr><td colspan="4" class="p-4 text-muted">{{ __('Henüz kazanç yok.') }}</td></tr>@endforelse</tbody></table></div>
    <div class="mt-3 max-w-4xl">{{ $lines->links() }}</div>

    @if ($payouts->isNotEmpty())
        <h2 class="mt-8 text-lg">{{ __('Ödemeler') }}</h2>
        <div class="mt-3 max-w-4xl overflow-x-auto rounded-lg border border-line bg-surface"><table class="w-full text-sm"><tbody>@foreach ($payouts as $p)<tr class="border-t border-line first:border-0"><td class="p-3">{{ $p->paid_at->format('d.m.Y') }}</td><td class="p-3">{{ $p->reference }}</td><td class="p-3 text-right">{{ money($p->amount) }}</td></tr>@endforeach</tbody></table></div>
    @endif
</x-layouts.admin>
