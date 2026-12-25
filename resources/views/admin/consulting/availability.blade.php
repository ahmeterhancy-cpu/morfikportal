@php($days = [1 => __('Pazartesi'), 2 => __('Salı'), 3 => __('Çarşamba'), 4 => __('Perşembe'), 5 => __('Cuma'), 6 => __('Cumartesi'), 7 => __('Pazar')])
@php($short = [1 => __('Pzt'), 2 => __('Sal'), 3 => __('Çar'), 4 => __('Per'), 5 => __('Cum'), 6 => __('Cmt'), 7 => __('Paz')])
<x-layouts.admin :title="__('Danışmanlık')" :subtitle="__('Müsaitlik ve randevu kuralları')">
    @include('admin.consulting._tabs', ['tab' => 'musaitlik'])
    @if ($instructors->count() > 1)<form method="GET" class="mb-5 w-64"><x-ui.select name="egitmen" :label="__('Eğitmen')" :value="$instructor->id" :options="$instructors->pluck('name', 'id')->all()" onchange="this.form.submit()" /></form>@endif

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="min-w-0"><x-admin.section :title="__('Haftalık müsaitlik')" icon="clock">
            <ul class="space-y-2 text-sm">
                @forelse ($rules as $r)
                    <li class="rounded-md border border-line" x-data="{ edit: false }">
                        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2">
                            <span @class(['text-muted line-through' => ! $r->is_active])>{{ $days[$r->weekday] }} {{ substr($r->start_time, 0, 5) }}–{{ substr($r->end_time, 0, 5) }}
                                <span class="text-muted">· {{ __(':n dk adım', ['n' => $r->slot_minutes]) }}@if ($r->buffer_minutes) · {{ __(':n dk ara', ['n' => $r->buffer_minutes]) }}@endif</span></span>
                            <span class="flex items-center gap-3">
                                @unless ($r->is_active)<x-ui.badge tone="neutral">{{ __('Kapalı') }}</x-ui.badge>@endunless
                                <button type="button" class="text-brand" x-on:click="edit = !edit" :aria-expanded="edit">{{ __('Düzenle') }}</button>
                                <form method="POST" action="{{ route('admin.consulting.rules.destroy', $r) }}">@csrf @method('DELETE')<button class="text-danger">{{ __('Sil') }}</button></form>
                            </span>
                        </div>
                        <form method="POST" action="{{ route('admin.consulting.rules.update', $r) }}" class="grid grid-cols-2 gap-3 border-t border-line p-3 sm:grid-cols-3" x-show="edit" x-cloak>@csrf @method('PUT')
                            <x-ui.select name="weekday" :label="__('Gün')" :options="$days" :value="$r->weekday" />
                            <x-ui.input name="start_time" type="time" :label="__('Başlangıç')" :value="substr($r->start_time, 0, 5)" />
                            <x-ui.input name="end_time" type="time" :label="__('Bitiş')" :value="substr($r->end_time, 0, 5)" />
                            <x-ui.input name="slot_minutes" type="number" min="15" max="240" :label="__('Adım (dk)')" :value="$r->slot_minutes" />
                            <x-ui.input name="buffer_minutes" type="number" min="0" max="120" :label="__('Ara (dk)')" :value="$r->buffer_minutes" />
                            <div class="flex items-end"><x-ui.switch name="is_active" :checked="$r->is_active">{{ __('Açık') }}</x-ui.switch></div>
                            <div class="col-span-2 sm:col-span-3"><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button></div>
                        </form>
                    </li>
                @empty<li class="text-muted">{{ __('Henüz müsaitlik tanımlı değil.') }}</li>@endforelse
            </ul>
            <form method="POST" action="{{ route('admin.consulting.rules.store') }}" class="mt-4 grid grid-cols-2 gap-3 border-t border-line pt-4 sm:grid-cols-3">@csrf<input type="hidden" name="instructor_id" value="{{ $instructor->id }}">
                <x-ui.select name="weekday" :label="__('Gün')" :options="$days" />
                <x-ui.input name="start_time" type="time" :label="__('Başlangıç')" value="10:00" />
                <x-ui.input name="end_time" type="time" :label="__('Bitiş')" value="17:00" />
                <x-ui.input name="slot_minutes" type="number" min="15" max="240" :label="__('Adım (dk)')" value="60" />
                <x-ui.input name="buffer_minutes" type="number" min="0" max="120" :label="__('Ara (dk)')" value="0" />
                <div class="flex items-end"><x-ui.button type="submit" size="sm">{{ __('Ekle') }}</x-ui.button></div>
            </form>
            @if ($rules->isNotEmpty())
                <form method="POST" action="{{ route('admin.consulting.rules.copy') }}" class="mt-4 space-y-3 border-t border-line pt-4" onsubmit="return confirm('{{ __('Seçilen günlerin mevcut saatleri silinip yerine kopyalanacak. Devam edilsin mi?') }}')">@csrf<input type="hidden" name="instructor_id" value="{{ $instructor->id }}">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="w-44"><x-ui.select name="from" :label="__('Bu günün saatlerini')" :options="$days" :value="$rules->first()->weekday" /></div>
                        <fieldset class="min-w-0"><legend class="mb-1.5 text-sm font-medium">{{ __('şu günlere kopyala') }}</legend>
                            <div class="flex flex-wrap gap-1.5">@foreach ($short as $n => $label)<label class="cursor-pointer"><input type="checkbox" name="to[]" value="{{ $n }}" class="peer sr-only"><span class="block rounded-md border border-line-strong px-2.5 py-1.5 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ $label }}</span></label>@endforeach</div>
                        </fieldset>
                        <x-ui.button type="submit" size="sm" variant="secondary">{{ __('Kopyala') }}</x-ui.button>
                    </div>
                </form>
            @endif
        </x-admin.section></div>

        <div class="min-w-0"><x-admin.section :title="__('Tarih istisnaları')" icon="calendar">
            <ul class="space-y-2 text-sm">@forelse ($exceptions as $e)<li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-line px-3 py-2"><span>{{ tr_date($e->date) }} · {{ $e->is_available ? __('Ek mesai') : __('Kapalı') }} @if ($e->start_time){{ substr($e->start_time, 0, 5) }}–{{ substr($e->end_time, 0, 5) }}@else {{ __('(tüm gün)') }}@endif @if ($e->note)<span class="text-muted">· {{ $e->note }}</span>@endif</span><form method="POST" action="{{ route('admin.consulting.exceptions.destroy', $e) }}">@csrf @method('DELETE')<button class="text-danger">{{ __('Sil') }}</button></form></li>@empty<li class="text-muted">{{ __('İstisna yok.') }}</li>@endforelse</ul>
            <form method="POST" action="{{ route('admin.consulting.exceptions.store') }}" class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-2">@csrf<input type="hidden" name="instructor_id" value="{{ $instructor->id }}">
                <x-ui.input name="date" type="date" :label="__('Tarih')" required /><x-ui.select name="is_available" :label="__('Tür')" :options="['0' => __('Kapalı'), '1' => __('Ek mesai')]" />
                <x-ui.input name="start_time" type="time" :label="__('Başlangıç (boş = tüm gün)')" /><x-ui.input name="end_time" type="time" :label="__('Bitiş')" />
                <div class="sm:col-span-2"><x-ui.input name="note" :label="__('Not')" maxlength="200" :placeholder="__('Tatil, izin…')" /></div>
                <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('Ekle') }}</x-ui.button></div></form>
        </x-admin.section></div>

        <div class="min-w-0"><x-admin.section :title="__('Öğrencinin göreceği saatler')" :description="__('60 dk görüşme, 14 gün')" icon="eye">
            @forelse ($preview as $day => $times)
                <div class="flex gap-3 border-b border-line py-2 text-sm last:border-0"><span class="w-24 shrink-0 font-medium">{{ $short[\Illuminate\Support\Carbon::parse($day)->isoWeekday()] }} {{ \Illuminate\Support\Carbon::parse($day)->format('d.m') }}</span><span class="min-w-0 break-words tabular-nums text-muted">{{ implode(' · ', $times) }}</span></div>
            @empty<p class="text-sm text-muted">{{ __('Önümüzdeki 14 günde boş saat yok.') }}</p>@endforelse
        </x-admin.section></div>

        @if ($profile)
            <div class="min-w-0"><x-admin.section :title="__('Profil sayfası')" :description="__('Randevu al bölümü')" icon="user">
                <form method="POST" action="{{ route('admin.consulting.booking-profile') }}" class="space-y-2">@csrf @method('PUT')<input type="hidden" name="instructor_id" value="{{ $instructor->id }}">
                    <x-ui.switch name="accepts_bookings" :checked="$profile->accepts_bookings" :description="__('Paketleriniz ve müsait saatleriniz profilinizde görünür.')">{{ __('Profilde randevu alınsın') }}</x-ui.switch>
                    <div class="flex flex-wrap items-center gap-4"><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button>
                        @if ($profile->is_public)<a href="{{ url('/egitmenler/'.$profile->slug) }}#randevu" target="_blank" rel="noopener" class="text-sm text-brand underline">{{ __('Profili görüntüle') }}</a>@endif</div>
                </form>
            </x-admin.section></div>
        @endif

        @if (auth()->user()->hasRole('yonetici'))
            <div class="min-w-0"><x-admin.section :title="__('Randevu kuralları')" :description="__('tüm eğitmenler')" icon="settings" id="kurallar">
                <form method="POST" action="{{ route('admin.consulting.options') }}" class="grid gap-3 sm:grid-cols-2">@csrf @method('PUT')
                    <x-ui.input name="min_lead_hours" type="number" min="0" max="168" :label="__('En erken randevu (saat sonra)')" :value="$options['min_lead_hours']" />
                    <x-ui.input name="max_days_ahead" type="number" min="1" max="365" :label="__('En ileri tarih (gün)')" :value="$options['max_days_ahead']" />
                    <x-ui.input name="cancel_hours" type="number" min="0" max="168" :label="__('İptal/erteleme süresi (saat önce)')" :value="$options['cancel_hours']" />
                    <x-ui.input name="student_reschedule_limit" type="number" min="0" max="10" :label="__('Öğrenci erteleme hakkı (0 = kapalı)')" :value="$options['student_reschedule_limit']" />
                    <x-ui.input name="reminder_hours" type="number" min="1" max="168" :label="__('Hatırlatma (saat önce)')" :value="$options['reminder_hours']" />
                    <div class="flex items-end"><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button></div>
                </form>
            </x-admin.section></div>
        @endif
    </div>
</x-layouts.admin>
