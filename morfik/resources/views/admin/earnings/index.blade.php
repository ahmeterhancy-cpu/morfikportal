<x-layouts.admin :title="__('Hakedişler')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    @if ($managerMissing)<x-ui.alert tone="warning" class="mb-4">{{ __('Yönetici payının gideceği hesap seçilmemiş. Yönetim › Ayarlar › Satış payları bölümünden seçin; o zamana kadar yönetici payı biriktirilir.') }} <a class="underline" href="{{ route('admin.settings') }}">{{ __('Ayarlar') }}</a></x-ui.alert>@endif

    <div class="grid max-w-5xl gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([[__('Sistem payı (toplam)'), $systemTotal], [__('Yönetici payı (toplam)'), $managerTotal], [__('Abonelik havuzunda bekleyen'), $poolWaiting], [__('Bugüne kadar ödenen'), $paidTotal]] as [$label, $amount])
            <x-ui.card padding="p-4"><p class="text-sm text-muted">{{ $label }}</p><p class="mt-1 text-2xl font-semibold">{{ money($amount) }}</p></x-ui.card>
        @endforeach
    </div>

    <h2 class="mt-8 text-lg">{{ __('Alacaklılar') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Ödemeyi bankadan havale/EFT ile siz yaparsınız; sonra buradan "Ödendi" işaretlersiniz. Site para göndermez. İade süresi dolmayan paylar "bekleyen" görünür.') }}</p>
    <div class="max-w-5xl space-y-3">
        @forelse ($balances as $uid => $b)
            @php($u = $users[$uid] ?? null)
            @continue(! $u)
            <x-ui.card padding="p-4"><div class="flex flex-wrap items-center gap-4">
                <div class="min-w-0 flex-1">
                    <p class="font-medium">{{ $u->name }}</p>
                    <p class="text-sm text-muted">@if ($u->payout_iban)<span class="font-mono">{{ trim(chunk_split($u->payout_iban, 4, ' ')) }}</span> · {{ $u->payout_holder }}@else{{ __('IBAN girilmemiş') }}@endif</p>
                </div>
                <div class="text-right text-sm"><p>{{ __('Ödenebilir') }}: <strong>{{ money($b['payable']) }}</strong></p><p class="text-muted">{{ __('Bekleyen') }}: {{ money($b['held']) }}</p></div>
                @if ($b['payable'] > 0)
                    <form method="POST" action="{{ route('admin.earnings.pay', $u) }}" class="flex flex-wrap items-end gap-2" onsubmit="return confirm('{{ __('Bu tutar havale ile ödendi olarak işaretlensin mi?') }}')">@csrf
                        <x-ui.input name="reference" :label="__('Açıklama / dekont no')" class="w-48" />
                        <x-ui.button type="submit" size="sm">{{ __('Ödendi işaretle') }}</x-ui.button>
                    </form>
                @endif
            </div></x-ui.card>
        @empty
            <x-ui.empty :title="__('Açık alacak yok')" />
        @endforelse
    </div>

    <x-ui.card class="mt-8 max-w-5xl space-y-4"><h2 class="text-lg">{{ __('Benim ödeme bilgilerim (yönetici payı için)') }}</h2>
        <form method="POST" action="{{ route('admin.earnings.iban') }}" class="grid gap-4 sm:grid-cols-2">@csrf @method('PUT')
            <x-ui.input name="payout_iban" :label="__('IBAN')" :value="old('payout_iban', $me->payout_iban)" placeholder="TR00 0000 0000 0000 0000 0000 00" autocomplete="off" />
            <x-ui.input name="payout_holder" :label="__('Hesap sahibi')" :value="old('payout_holder', $me->payout_holder)" />
            <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button></div>
        </form></x-ui.card>

    <h2 class="mt-8 text-lg">{{ __('Son ödemeler') }}</h2>
    <div class="mt-3 max-w-5xl overflow-x-auto rounded-lg border border-line bg-surface"><table class="w-full text-sm">
        <thead class="bg-line/40 text-left"><tr><th class="p-3">{{ __('Tarih') }}</th><th class="p-3">{{ __('Kişi') }}</th><th class="p-3">{{ __('IBAN') }}</th><th class="p-3">{{ __('Açıklama') }}</th><th class="p-3 text-right">{{ __('Tutar') }}</th></tr></thead>
        <tbody>@forelse ($payouts as $p)<tr class="border-t border-line"><td class="p-3">{{ $p->paid_at->format('d.m.Y H:i') }}</td><td class="p-3">{{ $p->user?->name }}</td><td class="p-3 font-mono text-xs">{{ $p->iban_snapshot }}</td><td class="p-3">{{ $p->reference }}</td><td class="p-3 text-right">{{ money($p->amount) }}</td></tr>@empty<tr><td colspan="5" class="p-4 text-muted">{{ __('Henüz ödeme yok.') }}</td></tr>@endforelse</tbody></table></div>

    <h2 class="mt-8 text-lg">{{ __('Son pay hareketleri') }}</h2>
    <div class="mt-3 max-w-5xl overflow-x-auto rounded-lg border border-line bg-surface"><table class="w-full text-sm">
        <thead class="bg-line/40 text-left"><tr><th class="p-3">{{ __('Tarih') }}</th><th class="p-3">{{ __('Kişi') }}</th><th class="p-3">{{ __('Kalem') }}</th><th class="p-3">{{ __('Durum') }}</th><th class="p-3 text-right">{{ __('Tutar') }}</th></tr></thead>
        <tbody>@foreach ($recent as $e)<tr class="border-t border-line"><td class="p-3">{{ $e->created_at->format('d.m.Y') }}</td><td class="p-3">{{ $e->user?->name ?? __('Yönetici') }} <span class="text-muted">· {{ $e->party === 'manager' ? __('yönetici payı') : __('eğitmen payı') }}</span></td><td class="p-3">{{ $e->orderItem?->title }}</td><td class="p-3">{{ ['open' => __('Açık'), 'paid' => __('Ödendi'), 'reversed' => __('İade/geri alındı'), 'distributed' => __('Dağıtıldı')][$e->status] ?? $e->status }}</td><td class="p-3 text-right">{{ money($e->amount) }}</td></tr>@endforeach</tbody></table></div>
</x-layouts.admin>
