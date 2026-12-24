@php
    $q = array_filter(['egitmen' => $instructor && ! $isInstructorOnly ? $instructor->id : null, 'gorunum' => $view === 'gun' ? 'gun' : null]);
    $nav = fn (array $extra) => route('admin.consulting.calendar', array_filter($extra + $q, fn ($v) => $v !== null));
    $weekdays = [1 => __('Pzt'), 2 => __('Sal'), 3 => __('Çar'), 4 => __('Per'), 5 => __('Cum'), 6 => __('Cmt'), 7 => __('Paz')];
    $canCreate = auth()->user()->can('create', \App\Models\Appointment::class);
    $last = $from->copy()->addDays($step - 1);
    $rangeLabel = $view === 'gun' ? tr_date_long($from) : $from->format('d.m').' – '.$last->format('d.m.Y');
    $todayKey = now()->format('Y-m-d');
    $tones = ['completed' => 'border-success bg-success-50', 'no_show' => 'border-warning bg-warning-50', 'scheduled' => 'border-brand bg-brand-50'];
@endphp
<x-layouts.admin :title="__('Danışmanlık')" :subtitle="__('Randevu takvimi')">
    <x-slot:actions>
        @if ($canCreate)<x-ui.button size="sm" x-data x-on:click="$dispatch('open-modal-elle-randevu')"><x-layouts.icon name="plus" class="size-4" /><span class="hidden sm:inline">{{ __('Elle randevu') }}</span><span class="sr-only sm:hidden">{{ __('Elle randevu') }}</span></x-ui.button>@endif
    </x-slot:actions>
    @include('admin.consulting._tabs', ['tab' => 'takvim'])

    <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex rounded-md border border-line-strong">
            <a href="{{ $nav(['tarih' => $from->copy()->subDays($step)->format('Y-m-d')]) }}" class="grid size-9 place-items-center hover:bg-paper" aria-label="{{ __('Önceki') }}"><span aria-hidden="true">‹</span></a>
            <a href="{{ $nav(['tarih' => $todayKey]) }}" class="grid h-9 place-items-center border-x border-line-strong px-3 text-sm hover:bg-paper">{{ __('Bugün') }}</a>
            <a href="{{ $nav(['tarih' => $from->copy()->addDays($step)->format('Y-m-d')]) }}" class="grid size-9 place-items-center hover:bg-paper" aria-label="{{ __('Sonraki') }}"><span aria-hidden="true">›</span></a>
        </div>
        <p class="text-sm font-medium tabular-nums">{{ $rangeLabel }}</p>
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-md border border-line-strong text-sm" role="group" aria-label="{{ __('Görünüm') }}">
                <a href="{{ route('admin.consulting.calendar', array_filter(['tarih' => $date->format('Y-m-d'), 'egitmen' => $q['egitmen'] ?? null])) }}" @class(['grid h-9 place-items-center px-3', 'bg-brand-50 font-medium text-brand' => $view === 'hafta']) @if ($view === 'hafta') aria-current="true" @endif>{{ __('Hafta') }}</a>
                <a href="{{ route('admin.consulting.calendar', array_filter(['tarih' => $date->format('Y-m-d'), 'egitmen' => $q['egitmen'] ?? null, 'gorunum' => 'gun'])) }}" @class(['grid h-9 place-items-center border-l border-line-strong px-3', 'bg-brand-50 font-medium text-brand' => $view === 'gun']) @if ($view === 'gun') aria-current="true" @endif>{{ __('Gün') }}</a>
            </div>
            @unless ($isInstructorOnly)
                <form method="GET" class="w-48">
                    <input type="hidden" name="tarih" value="{{ $from->format('Y-m-d') }}">@if ($view === 'gun')<input type="hidden" name="gorunum" value="gun">@endif
                    <x-ui.select name="egitmen" aria-label="{{ __('Eğitmen') }}" :value="$instructor?->id" :options="$instructors->pluck('name', 'id')->all()" :placeholder="__('Tüm eğitmenler')" onchange="this.form.submit()" />
                </form>
            @endunless
        </div>
    </div>

    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm border border-brand bg-brand-50" aria-hidden="true"></span>{{ __('Randevu') }}</span>
        @if ($instructor)
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm border border-dashed border-line-strong bg-surface" aria-hidden="true"></span>{{ __('Boş saat') }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-paper" aria-hidden="true"></span>{{ __('Kapalı / geçmiş') }}</span>
        @else
            <span>{{ __('Boş saatleri görmek için eğitmen seçin.') }}</span>
        @endif
    </div>

    <div @class(['mt-4 grid gap-6', 'xl:grid-cols-[minmax(0,1fr)_20rem]' => $selected])>
        <div class="min-w-0">
            @if (! $times)
                <x-ui.empty :title="__('Bu aralıkta randevu ya da müsait saat yok')" />
            @else
                {{-- Masaüstü: ızgara --}}
                <div class="hidden overflow-x-auto rounded-lg border border-line bg-surface md:block">
                    <table class="w-full border-collapse text-sm">
                        <thead><tr>
                            <th scope="col" class="w-16 border-b border-line px-2 py-2 text-left text-xs font-medium text-muted">{{ __('Saat') }}</th>
                            @foreach ($days as $d)
                                <th scope="col" @class(['border-b border-l border-line px-2 py-2 text-left font-medium', 'text-brand' => $d->format('Y-m-d') === $todayKey])>
                                    <a href="{{ route('admin.consulting.calendar', array_filter(['tarih' => $d->format('Y-m-d'), 'gorunum' => 'gun', 'egitmen' => $q['egitmen'] ?? null])) }}" class="hover:underline">{{ $weekdays[$d->isoWeekday()] }} {{ $d->format('d.m') }}</a>
                                </th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                            @foreach ($times as $t)
                                <tr>
                                    <th scope="row" class="border-t border-line px-2 py-1.5 text-left align-top text-xs font-medium tabular-nums text-muted">{{ $t }}</th>
                                    @foreach ($days as $d)
                                        @php($cell = $cells[$d->format('Y-m-d')][$t])
                                        <td @class(['h-14 border-l border-t border-line p-1 align-top', 'bg-paper' => in_array($cell['type'], ['closed', 'past'])])>
                                            @include('admin.consulting._calendar-cell', ['cell' => $cell, 'day' => $d, 'time' => $t])
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobil: gün seçici + liste --}}
                <div class="md:hidden" x-data="{ day: @js($days->first(fn ($d) => $d->format('Y-m-d') === ($selected?->starts_at->format('Y-m-d') ?? $todayKey))?->format('Y-m-d') ?? $days->first()->format('Y-m-d')) }">
                    <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" role="tablist">
                        @foreach ($days as $d)
                            <button type="button" role="tab" x-on:click="day = '{{ $d->format('Y-m-d') }}'" :aria-selected="day === '{{ $d->format('Y-m-d') }}'"
                                    :class="day === '{{ $d->format('Y-m-d') }}' ? 'border-brand bg-brand text-white' : 'border-line-strong'"
                                    class="flex w-16 shrink-0 flex-col items-center rounded-md border py-1.5 text-sm">
                                <span class="text-xs">{{ $weekdays[$d->isoWeekday()] }}</span><span class="font-semibold">{{ $d->format('d') }}</span>
                            </button>
                        @endforeach
                    </div>
                    @foreach ($days as $d)
                        <ul class="mt-3 divide-y divide-line rounded-lg border border-line bg-surface" x-show="day === '{{ $d->format('Y-m-d') }}'" @if (! $loop->first) x-cloak @endif>
                            @foreach ($times as $t)
                                @php($cell = $cells[$d->format('Y-m-d')][$t])
                                @continue($cell['type'] === 'closed')
                                <li class="flex gap-3 px-3 py-2"><span class="w-12 shrink-0 pt-1 text-xs font-medium tabular-nums text-muted">{{ $t }}</span><div class="min-w-0 flex-1">@include('admin.consulting._calendar-cell', ['cell' => $cell, 'day' => $d, 'time' => $t])</div></li>
                            @endforeach
                            @if (collect($cells[$d->format('Y-m-d')])->every(fn ($c) => $c['type'] === 'closed'))<li class="px-3 py-3 text-sm text-muted">{{ __('Bu gün kapalı.') }}</li>@endif
                        </ul>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($selected)
            <aside class="min-w-0" id="randevu">
                <x-admin.section :title="__('Randevu')" icon="calendar">
                    <div class="mb-4 space-y-1 text-sm">
                        <p class="text-base font-medium">{{ tr_date_long($selected->starts_at) }} · {{ $selected->starts_at->format('H:i') }}–{{ $selected->ends_at->format('H:i') }}</p>
                        <p>{{ $selected->user?->name }} <span class="text-muted">· {{ $selected->user?->email }}@if ($selected->user?->phone) · {{ $selected->user->phone }}@endif</span></p>
                        <p class="text-muted">{{ $selected->credit?->package?->title ?? __('Haksız kayıt') }}@if ($selected->credit) · {{ __(':r / :t hak kaldı', ['r' => $selected->credit->remaining, 't' => $selected->credit->total]) }}@endif</p>
                        <p class="text-muted">{{ __('Eğitmen') }}: {{ $selected->instructor?->name }} · {{ $selected->mode === 'in_person' ? __('Yüz yüze').($selected->location ? ' – '.$selected->location : '') : __('Online') }}</p>
                        <p><x-ui.badge :tone="match ($selected->status->value) { 'completed' => 'success', 'cancelled' => 'danger', 'no_show' => 'warning', default => 'brand' }">{{ $selected->status->label() }}</x-ui.badge>
                            @if ($selected->meeting_url)<a href="{{ $selected->meeting_url }}" target="_blank" rel="noopener" class="ml-2 text-brand underline">{{ __('Bağlantıyı aç') }}</a>@endif</p>
                    </div>
                    @can('manage', $selected)
                        @if ($selected->status !== \App\Enums\AppointmentStatus::Cancelled)<div class="border-t border-line pt-4">@include('admin.consulting._appointment-actions', ['a' => $selected])</div>@endif
                    @endcan
                    <div class="mt-4 border-t border-line pt-3"><a href="{{ $nav(['tarih' => $from->format('Y-m-d')]) }}" class="text-sm text-brand underline">{{ __('Kapat') }}</a></div>
                </x-admin.section>
            </aside>
        @endif
    </div>

    @if ($canCreate)@include('admin.consulting._manual-modal')@endif
</x-layouts.admin>
