<x-layouts.admin :title="__('Gösterge Paneli')" :subtitle="__('Hoş geldiniz, :name.', ['name' => auth()->user()->name])">
    @if ($isAdmin)
        <x-slot:actions><x-ui.button :href="route('admin.reports')" variant="secondary" size="sm">{{ __('Raporlar') }}</x-ui.button></x-slot:actions>
    @endif
    @if (session('status'))<x-ui.alert tone="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
    @if ($isAdmin && $overbooked > 0)<x-ui.alert tone="warning" class="mb-6">{{ __(':n bilet kontenjan dolduktan sonra satıldı (fazla satış). Etkinlik oturumlarını kontrol edin.', ['n' => $overbooked]) }}</x-ui.alert>@endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($isAdmin)
            <x-admin.stat icon="chart" :label="__('Bugünkü ciro')" :value="money($revenueToday)" :note="__(':n sipariş', ['n' => $ordersToday])" />
            <x-admin.stat icon="wallet" :label="__('Bu ay ciro')" :value="money($revenueMonth)" :note="$revenueTrend ? __(':t geçen ayın aynı gününe göre', ['t' => $revenueTrend]) : __('Son 30 gün: :a', ['a' => money($revenue30)])" />
            <x-admin.stat icon="users" :label="__('Bu ay yeni öğrenci')" :value="$studentsMonth" :note="__('Toplam :n', ['n' => $students]).($studentsTrend ? ' · '.$studentsTrend : '')" :href="url('/yonetim/ogrenciler')" />
            @if (feature('membership_page'))
                <x-admin.stat icon="repeat" :label="__('Aktif abonelik')" :value="$activeSubscriptions" :note="$endingSubscriptions ? __(':n tanesi 7 gün içinde bitiyor', ['n' => $endingSubscriptions]) : null" :href="url('/yonetim/abonelikler/aboneler')" />
            @else
                <x-admin.stat icon="award" :label="__('Eğitim tamamlama')" :value="'%'.$completionRate" />
            @endif
        @endif
    </div>

    @if ($isAdmin)
        {{-- Bekleyen işler --}}
        <h2 class="mt-8 mb-3 text-base font-semibold">{{ __('Bekleyen işler') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat icon="receipt" :label="__('Onay bekleyen havale')" :value="$pendingTransfers" :href="url('/yonetim/siparisler?durum=pending&yontem=bank_transfer')" :tone="$pendingTransfers ? 'warning' : 'brand'" />
            @if (feature('shop'))<x-admin.stat icon="truck" :label="__('Kargo bekleyen')" :value="$pendingShipping" :href="url('/yonetim/siparisler?kargo=bekliyor')" :tone="$pendingShipping ? 'accent' : 'brand'" :note="$lowStock ? __(':n üründe stok azaldı', ['n' => $lowStock]) : null" />@endif
            <x-admin.stat icon="inbox" :label="__('Yeni mesaj')" :value="$newMessages" :href="url('/yonetim/mesajlar')" :tone="$newMessages ? 'accent' : 'brand'" />
            @if (feature('appointments'))<x-admin.stat icon="calendar" :label="__('Bugünkü randevu')" :value="$appointmentsToday" :href="url('/yonetim/danismanlik')" />@endif
            <x-admin.stat icon="star" :label="__('Onay bekleyen yorum')" :value="$pendingReviews" :href="url('/yonetim/yorumlar')" :tone="$pendingReviews ? 'accent' : 'brand'" />
            <x-admin.stat icon="help" :label="__('Yanıt bekleyen soru')" :value="$pendingQuestions" :href="url('/yonetim/sorular')" :tone="$pendingQuestions ? 'accent' : 'brand'" />
        </div>

        {{-- Son 6 ay satış (saf SVG, yığılmış) --}}
        @php($G = \App\Services\Sales\SalesGroups::class)
        <x-admin.section :title="__('Son 6 ay satış')" icon="chart" class="mt-8">
            @if (array_sum(array_column($monthly['months'], 'total')) === 0)
                <p class="text-sm text-muted">{{ __('Son 6 ayda satış yok.') }}</p>
            @else
                <svg viewBox="0 0 600 160" preserveAspectRatio="none" class="h-48 w-full" role="img" aria-label="{{ __('Son 6 ay ciro grafiği') }}">
                    <line x1="0" y1="159.5" x2="600" y2="159.5" class="text-muted" stroke="currentColor" stroke-opacity="0.3" stroke-width="1" vector-effect="non-scaling-stroke" />
                    @foreach ($monthly['months'] as $i => $m)
                        @php($y = 159)
                        @foreach ($m['parts'] as $type => $amount)
                            @continue($amount <= 0)
                            @php($h = $amount / $monthly['max'] * 150)
                            @php($y -= $h)
                            <rect x="{{ $i * 100 + 22 }}" y="{{ $y }}" width="56" height="{{ $h }}" fill="currentColor" class="{{ $G::fill($type) }}"><title>{{ $m['label'] }} · {{ \App\Services\Sales\SalesStats::groups()[$type] ?? $type }}: {{ money($amount) }}</title></rect>
                        @endforeach
                    @endforeach
                </svg>
                <div class="flex text-center text-xs text-muted">
                    @foreach ($monthly['months'] as $m)<div class="min-w-0 flex-1"><span class="block">{{ $m['label'] }}</span><span class="block font-medium tabular-nums text-ink">{{ money($m['total']) }}</span></div>@endforeach
                </div>
                <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                    @foreach ($monthly['groups'] as $type => $label)<li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm {{ $G::bg($type) }}" aria-hidden="true"></span>{{ $label }}</li>@endforeach
                </ul>
            @endif
        </x-admin.section>
    @else
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.stat icon="star" :label="__('Onay bekleyen yorum')" :value="$pendingReviews" :href="url('/yonetim/yorumlar')" :tone="$pendingReviews ? 'accent' : 'brand'" />
            <x-admin.stat icon="help" :label="__('Yanıt bekleyen soru')" :value="$pendingQuestions" :href="url('/yonetim/sorular')" :tone="$pendingQuestions ? 'accent' : 'brand'" />
        </div>
    @endif

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="rounded-lg border border-line bg-surface shadow-card">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-base font-semibold">{{ __('Yaklaşan oturumlar') }}</h2>
                <a href="{{ url('/yonetim/oturumlar') }}" class="text-sm text-brand hover:underline">{{ __('Tümü') }}</a>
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
                            <span class="min-w-0"><span class="block font-medium tabular-nums">{{ $o->number }}</span><span class="block truncate text-muted">{{ $o->user->name }} · {{ $o->created_at->format('d.m H:i') }}</span></span>
                            <span class="flex shrink-0 items-center gap-3"><span class="tabular-nums">{{ money($o->total) }}</span><x-ui.badge :tone="$o->statusTone()">{{ $o->status->label() }}</x-ui.badge></span>
                        </a></li>
                    @empty
                        <li class="p-5"><x-ui.empty :title="__('Henüz sipariş yok')" /></li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>
</x-layouts.admin>
