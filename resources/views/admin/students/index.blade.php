<x-layouts.admin :title="__('Öğrenciler')" :subtitle="__(':n öğrenci', ['n' => $counts['']])">
    <x-slot:actions>
        <x-ui.button :href="route('admin.students.export', request()->only(['q', 'filtre', 'kurs']))" variant="secondary" size="sm"><x-layouts.icon name="download" class="size-4" />{{ __('CSV') }}</x-ui.button>
        <x-ui.button :href="route('admin.users.create')" size="sm">+ {{ __('Yeni öğrenci') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-admin.stat :label="__('Toplam')" :value="$counts['']" icon="users" />
        <x-admin.stat :label="__('Aktif eğitimi olan')" :value="$counts['aktif']" icon="book" tone="success" :href="request()->fullUrlWithQuery(['filtre' => 'aktif', 'page' => null])" />
        <x-admin.stat :label="__('Abone')" :value="$counts['abone']" icon="repeat" tone="accent" :href="request()->fullUrlWithQuery(['filtre' => 'abone', 'page' => null])" />
        <x-admin.stat :label="__('Son 30 gün')" :value="$counts['yeni']" icon="plus" tone="warning" :href="request()->fullUrlWithQuery(['filtre' => 'yeni', 'page' => null])" />
    </div>

    @include('admin.community._tabs', ['tabs' => $tabs, 'counts' => $counts, 'param' => 'filtre', 'current' => $filters['filtre']])

    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
        @if ($filters['filtre'] !== '')<input type="hidden" name="filtre" value="{{ $filters['filtre'] }}">@endif
        <div class="w-full sm:w-72"><x-ui.input name="q" type="search" :value="$filters['q']" :placeholder="__('Ad, e-posta, telefon')" aria-label="{{ __('Ara') }}" /></div>
        <div class="w-full sm:w-64"><x-ui.select name="kurs" :value="$filters['kurs']" :options="$courses" :placeholder="__('Tüm eğitimler')" aria-label="{{ __('Eğitim') }}" onchange="this.form.submit()" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Uygula') }}</x-ui.button>
        @if ($filters['q'] !== '' || $filters['kurs'])<a href="{{ route('admin.students.index', array_filter(['filtre' => $filters['filtre']])) }}" class="text-sm text-muted hover:text-ink">{{ __('Temizle') }}</a>@endif
    </form>

    <div class="mt-5 overflow-hidden rounded-lg border border-line bg-surface shadow-card">
        <ul class="divide-y divide-line">
            @forelse ($students as $s)
                <li>
                    <a href="{{ route('admin.students.show', $s) }}" class="flex items-center gap-3 px-4 py-3.5 hover:bg-paper/70 sm:px-5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-paper text-sm font-semibold text-muted" aria-hidden="true">{{ mb_strtoupper(mb_substr($s->name, 0, 1)) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-medium text-brand">{{ $s->name }}</span>
                                @unless ($s->hasVerifiedEmail())<x-ui.badge tone="warning">{{ __('Doğrulanmadı') }}</x-ui.badge>@endunless
                                @if ($s->deletion_requested_at)<x-ui.badge tone="danger">{{ __('Kapatma talebi') }}</x-ui.badge>@endif
                            </span>
                            <span class="block truncate text-sm text-muted">{{ $s->email }}@if ($s->phone) · {{ $s->phone }}@endif</span>
                        </span>
                        <span class="hidden shrink-0 grid-cols-3 gap-6 text-right text-sm md:grid">
                            <span><span class="block tabular-nums font-medium">{{ $s->enrollments_count }}</span><span class="text-xs text-muted">{{ __('Eğitim') }}</span></span>
                            <span><span class="block tabular-nums font-medium">{{ money((int) $s->spent) }}</span><span class="text-xs text-muted">{{ __(':n sipariş', ['n' => $s->orders_count]) }}</span></span>
                            <span><span class="block tabular-nums">{{ tr_date($s->created_at) }}</span><span class="text-xs text-muted">{{ __('Kayıt') }}</span></span>
                        </span>
                        <svg class="size-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m8 5 5 5-5 5"/></svg>
                    </a>
                </li>
            @empty
                <li class="p-6"><x-ui.empty :title="__('Öğrenci bulunamadı')" /></li>
            @endforelse
        </ul>
    </div>
    <div class="mt-6">{{ $students->links() }}</div>
</x-layouts.admin>
