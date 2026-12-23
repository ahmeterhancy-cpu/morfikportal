<x-layouts.admin :title="__('Gösterge Paneli')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <p class="text-muted">{{ __('Hoş geldiniz, :name.', ['name' => auth()->user()->name]) }}</p>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($isAdmin)
            <x-ui.card><p class="text-sm text-muted">{{ __('Bugünkü ciro') }}</p><p class="mt-1 text-2xl font-semibold">{{ money($revenueToday) }}</p><p class="text-xs text-muted">{{ __(':n sipariş', ['n' => $ordersToday]) }}</p></x-ui.card>
            <x-ui.card><p class="text-sm text-muted">{{ __('Son 30 gün ciro') }}</p><p class="mt-1 text-2xl font-semibold">{{ money($revenue30) }}</p></x-ui.card>
            <x-ui.card :href="url('/yonetim/siparisler?durum=pending&yontem=bank_transfer')"><p class="text-sm text-muted">{{ __('Onay bekleyen havale') }}</p><p class="mt-1 text-2xl font-semibold">{{ $pendingTransfers }}</p></x-ui.card>
            <x-ui.card :href="url('/yonetim/ogrenciler')"><p class="text-sm text-muted">{{ __('Öğrenci') }}</p><p class="mt-1 text-2xl font-semibold">{{ $students }}</p></x-ui.card>
            <x-ui.card :href="url('/yonetim/mesajlar')"><p class="text-sm text-muted">{{ __('Yeni mesaj') }}</p><p class="mt-1 text-2xl font-semibold">{{ $newMessages }}</p></x-ui.card>
        @endif
        <x-ui.card :href="url('/yonetim/yorumlar')"><p class="text-sm text-muted">{{ __('Onay bekleyen yorum') }}</p><p class="mt-1 text-2xl font-semibold">{{ $pendingReviews }}</p></x-ui.card>
        <x-ui.card :href="url('/yonetim/sorular')"><p class="text-sm text-muted">{{ __('Yanıt bekleyen soru') }}</p><p class="mt-1 text-2xl font-semibold">{{ $pendingQuestions }}</p></x-ui.card>
    </div>
    @if ($isAdmin && $overbooked > 0)<x-ui.alert tone="warning" class="mt-6">{{ __(':n bilet kontenjan dolduktan sonra satıldı (fazla satış). Etkinlik oturumlarını kontrol edin.', ['n' => $overbooked]) }}</x-ui.alert>@endif

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section><h2 class="text-xl">{{ __('Yaklaşan oturumlar') }}</h2>
            <div class="mt-3 space-y-2">@forelse ($upcoming as $s)<x-ui.card :href="route('admin.sessions.show', $s)" padding="p-3" class="flex items-center justify-between gap-3 text-sm"><span><span class="font-medium">{{ $s->course->title }}</span><br><span class="text-muted">{{ tr_date_long($s->starts_at) }} {{ $s->starts_at->format('H:i') }}</span></span><span class="shrink-0 text-right">{{ $s->sold }} / {{ $s->capacity ?? '∞' }}@if ($s->waiting)<br><x-ui.badge tone="accent">{{ $s->waiting }} {{ __('bekliyor') }}</x-ui.badge>@endif</span></x-ui.card>@empty<x-ui.empty :title="__('Yaklaşan oturum yok')" />@endforelse</div></section>
        @if ($isAdmin)
        <section><h2 class="text-xl">{{ __('Son siparişler') }}</h2>
            <div class="mt-3 space-y-2">@forelse ($recentOrders as $o)<x-ui.card :href="route('admin.orders.show', $o)" padding="p-3" class="flex items-center justify-between gap-3 text-sm"><span><span class="font-medium">{{ $o->number }}</span> · {{ $o->user->name }}</span><span class="flex shrink-0 items-center gap-2">{{ money($o->total) }}<x-ui.badge :tone="match($o->status->value) { 'paid' => 'success', 'pending' => 'warning', 'refunded' => 'neutral', default => 'danger' }">{{ $o->status->label() }}</x-ui.badge></span></x-ui.card>@empty<x-ui.empty :title="__('Henüz sipariş yok')" />@endforelse</div></section>
        @endif
    </div>
</x-layouts.admin>
