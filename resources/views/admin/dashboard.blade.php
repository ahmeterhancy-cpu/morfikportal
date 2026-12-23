<x-layouts.admin :title="__('Gösterge Paneli')" :subtitle="__('Hoş geldiniz, :name.', ['name' => auth()->user()->name])">
    @if (session('status'))<x-ui.alert tone="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
    @if ($isAdmin && $overbooked > 0)<x-ui.alert tone="warning" class="mb-6">{{ __(':n bilet kontenjan dolduktan sonra satıldı (fazla satış). Etkinlik oturumlarını kontrol edin.', ['n' => $overbooked]) }}</x-ui.alert>@endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($isAdmin)
            <x-admin.stat icon="chart" :label="__('Bugünkü ciro')" :value="money($revenueToday)" :note="__(':n sipariş', ['n' => $ordersToday])" />
            <x-admin.stat icon="wallet" :label="__('Son 30 gün ciro')" :value="money($revenue30)" />
            <x-admin.stat icon="receipt" :label="__('Onay bekleyen havale')" :value="$pendingTransfers" :href="url('/yonetim/siparisler?durum=pending&yontem=bank_transfer')" :tone="$pendingTransfers ? 'warning' : 'brand'" />
            <x-admin.stat icon="users" :label="__('Öğrenci')" :value="$students" :href="url('/yonetim/ogrenciler')" />
            <x-admin.stat icon="inbox" :label="__('Yeni mesaj')" :value="$newMessages" :href="url('/yonetim/mesajlar')" :tone="$newMessages ? 'accent' : 'brand'" />
        @endif
        <x-admin.stat icon="star" :label="__('Onay bekleyen yorum')" :value="$pendingReviews" :href="url('/yonetim/yorumlar')" :tone="$pendingReviews ? 'accent' : 'brand'" />
        <x-admin.stat icon="help" :label="__('Yanıt bekleyen soru')" :value="$pendingQuestions" :href="url('/yonetim/sorular')" :tone="$pendingQuestions ? 'accent' : 'brand'" />
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="rounded-lg border border-line bg-surface shadow-card">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold">{{ __('Yaklaşan oturumlar') }}</h2>
                <a href="{{ url('/yonetim/etkinlikler') }}" class="text-sm text-brand hover:underline">{{ __('Tümü') }}</a>
            </div>
            <ul class="divide-y divide-line">
                @forelse ($upcoming as $s)
                    <li><a href="{{ route('admin.sessions.show', $s) }}" class="flex items-center gap-4 px-5 py-3 text-sm hover:bg-paper/70">
                        <span class="grid w-12 shrink-0 place-items-center rounded-md border border-line py-1 text-center leading-tight"><span class="text-base font-semibold tabular-nums">{{ $s->starts_at->format('d') }}</span><span class="text-[0.65rem] uppercase text-muted">{{ $s->starts_at->translatedFormat('M') }}</span></span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ $s->course->title }}</span><span class="text-muted">{{ tr_date_long($s->starts_at) }} · {{ $s->starts_at->format('H:i') }}</span></span>
                        <span class="shrink-0 text-right tabular-nums">{{ $s->sold }} / {{ $s->capacity ?? '∞' }}@if ($s->waiting)<br><x-ui.badge tone="accent">{{ $s->waiting }} {{ __('bekliyor') }}</x-ui.badge>@endif</span>
                    </a></li>
                @empty
                    <li class="p-5"><x-ui.empty :title="__('Yaklaşan oturum yok')" /></li>
                @endforelse
            </ul>
        </section>
        @if ($isAdmin)
            <section class="rounded-lg border border-line bg-surface shadow-card">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <h2 class="text-base font-semibold">{{ __('Son siparişler') }}</h2>
                    <a href="{{ url('/yonetim/siparisler') }}" class="text-sm text-brand hover:underline">{{ __('Tümü') }}</a>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($recentOrders as $o)
                        <li><a href="{{ route('admin.orders.show', $o) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-paper/70">
                            <span class="min-w-0"><span class="block font-medium tabular-nums">{{ $o->number }}</span><span class="block truncate text-muted">{{ $o->user->name }}</span></span>
                            <span class="flex shrink-0 items-center gap-3"><span class="tabular-nums">{{ money($o->total) }}</span><x-ui.badge :tone="match($o->status->value) { 'paid' => 'success', 'pending' => 'warning', 'refunded' => 'neutral', default => 'danger' }">{{ $o->status->label() }}</x-ui.badge></span>
                        </a></li>
                    @empty
                        <li class="p-5"><x-ui.empty :title="__('Henüz sipariş yok')" /></li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>
</x-layouts.admin>
