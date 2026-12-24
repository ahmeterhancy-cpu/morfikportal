<x-layouts.admin :title="__('Oturumlar')" :subtitle="__('Tüm etkinliklerin oturumları')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.calendar')" variant="secondary" size="sm"><x-layouts.icon name="calendar" class="size-4" /><span class="hidden sm:inline">{{ __('Takvim') }}</span></x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat :label="__('Bugün')" :value="$stats['today']" icon="clock" :href="route('admin.sessions.index', ['durum' => 'bugun'])" :note="__('oturum günü')" />
        <x-admin.stat :label="__('Yaklaşan oturum')" :value="$stats['upcoming']" icon="calendar" :href="route('admin.sessions.index')" />
        <x-admin.stat :label="__('Satılan bilet')" :value="$stats['tickets']" icon="ticket" tone="accent" :note="__('yaklaşan oturumlarda')" />
        <x-admin.stat :label="__('Katılım oranı')" :value="$stats['rate'] !== null ? '%'.$stats['rate'] : '—'" icon="chart" tone="success" :note="__('son 90 gün')" />
    </div>

    <nav class="mt-6 flex gap-1 overflow-x-auto border-b border-line" aria-label="{{ __('Oturum durumu') }}">
        @foreach (['bugun' => __('Bugün'), 'yaklasan' => __('Yaklaşan'), 'gecmis' => __('Geçmiş'), 'iptal' => __('İptal'), 'tumu' => __('Tümü')] as $key => $label)
            <a href="{{ route('admin.sessions.index', array_filter(['durum' => $key, 'etkinlik' => $courseId, 'egitmen' => $instructorId, 'q' => $search])) }}" @if ($filter === $key) aria-current="page" @endif
                @class(['whitespace-nowrap border-b-2 px-4 py-2.5 text-sm', 'border-brand font-medium text-brand' => $filter === $key, 'border-transparent text-muted hover:text-ink' => $filter !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-2" role="search">
        <input type="hidden" name="durum" value="{{ $filter }}">
        <div class="min-w-48 flex-1 sm:max-w-xs"><x-ui.input name="q" :value="$search" :placeholder="__('Etkinlik ara')" :aria-label="__('Ara')" class="!h-10" /></div>
        <div class="min-w-48 flex-1 sm:max-w-xs"><x-ui.select name="etkinlik" :options="$courses" :value="$courseId" :placeholder="__('Tüm etkinlikler')" :aria-label="__('Etkinlik')" class="!h-10" onchange="this.form.submit()" /></div>
        @unless ($own)
            <div class="min-w-48 flex-1 sm:max-w-xs"><x-ui.select name="egitmen" :options="$instructors" :value="$instructorId" :placeholder="__('Tüm eğitmenler')" :aria-label="__('Eğitmen')" class="!h-10" onchange="this.form.submit()" /></div>
        @endunless
        <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Süz') }}</x-ui.button>
    </form>

    <div class="relative mt-4 overflow-x-auto rounded-lg border border-line bg-surface shadow-card">
        <table class="w-full min-w-[52rem] text-sm">
            <thead class="border-b border-line text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Tarih') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Etkinlik') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Doluluk') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Katılım') }}</th>
                    <th class="px-4 py-3"><span class="sr-only">{{ __('İşlemler') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($sessions as $s)
                    @php($rate = \App\Http\Controllers\Admin\SessionListController::rateFor($s->attended_count, $s->sold_count, $s->past_days_count))
                    @php($fill = $s->capacity ? min(100, (int) round($s->sold_count * 100 / $s->capacity)) : null)
                    <tr class="hover:bg-paper/60">
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="font-medium">{{ tr_date_long($s->starts_at, $s->ends_at) }}</span>
                            <span class="block text-xs text-muted">@if ($s->isMultiDay()){{ __(':n gün', ['n' => $s->days->count()]) }}@else{{ $s->starts_at->format('H:i') }}–{{ $s->ends_at->format('H:i') }}@endif
                                @if ($s->days->contains(fn ($d) => $d->isToday())) · <span class="font-medium text-brand">{{ __('Bugün') }}</span>@endif</span>
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.events.sessions', $s->course) }}" class="font-medium hover:text-brand">{{ $s->course->title }}</a>
                            <span class="block text-xs text-muted">{{ $s->placeLabel() }}@if (! $own && $s->course->instructorSummary()) · {{ $s->course->instructorSummary() }}@endif</span>
                            @if ($s->status === \App\Enums\EventSessionStatus::Cancelled)<x-ui.badge tone="danger" class="mt-1">{{ $s->status->label() }}</x-ui.badge>@endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="tabular-nums">{{ $s->sold_count }} / {{ $s->capacity ?? '∞' }}</span>
                            @if ($fill !== null)<div class="mt-1 w-28"><x-ui.progress :value="$fill" /></div>@endif
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $rate !== null ? '%'.$rate : '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.sessions.attendance', $s) }}" class="text-brand hover:underline">{{ __('Yoklama') }}</a>
                            <span class="text-line-strong" aria-hidden="true">·</span> <a href="{{ route('admin.sessions.show', $s) }}" class="text-brand hover:underline">{{ __('Katılımcılar') }}</a>
                            @can('update', $s->course)<span class="text-line-strong" aria-hidden="true">·</span> <a href="{{ route('admin.events.sessions', $s->course) }}" class="text-brand hover:underline">{{ __('Düzenle') }}</a>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-muted">{{ __('Bu süzgece uyan oturum yok.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sessions->links() }}</div>
</x-layouts.admin>
