@php
    $weekdays = [1 => __('Pzt'), 2 => __('Sal'), 3 => __('Çar'), 4 => __('Per'), 5 => __('Cum'), 6 => __('Cmt'), 7 => __('Paz')];
    $dayList = collect($days)->map(function ($times, $key) use ($weekdays) {
        $d = \Illuminate\Support\Carbon::parse($key);
        return ['key' => $key, 'w' => $weekdays[$d->isoWeekday()], 'n' => $d->day, 'm' => $d->translatedFormat('M'), 'label' => tr_date_long($d), 'times' => $times];
    })->values();
    $firstDay = $dayList->firstWhere('key', $requestedDate)['key'] ?? $dayList->first()['key'] ?? null;
    $cancelHours = (int) setting('appointments.cancel_hours', 24);
@endphp
<x-layouts.panel :title="__('Randevularım')">
    <h1 class="text-3xl">{{ __('Randevularım') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('booking_error'))<x-ui.alert tone="danger" class="mt-4">{{ session('booking_error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mt-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="min-w-0 space-y-6">
            <section><h2 class="text-xl">{{ __('Yaklaşan randevular') }}</h2>
                <div class="mt-3 space-y-3">
                    @forelse ($upcoming as $a)
                        <x-ui.card class="space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="font-medium">{{ tr_date_long($a->starts_at) }} · {{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }}</p>
                                @if ($rescheduling?->id === $a->id)<x-ui.badge tone="warning">{{ __('Erteleniyor') }}</x-ui.badge>@endif
                            </div>
                            <p class="text-sm text-muted">{{ $a->instructor->name }} · {{ $a->mode === 'in_person' ? __('Yüz yüze').($a->location ? ' ('.$a->location.')' : '') : __('Online') }}</p>
                            @if ($a->mode === 'in_person')<p class="text-sm text-muted">{{ __('Görüşme adresi size ayrıca bildirilecek.') }}</p>
                            @elseif ($a->linkVisible())<x-ui.button :href="$a->meeting_url" target="_blank" rel="noopener" size="sm">{{ __('Görüşmeye katıl') }}</x-ui.button>
                            @elseif ($a->meeting_url)<p class="text-sm text-muted">{{ __('Görüşme bağlantısı başlamadan :n dk önce burada görünür.', ['n' => setting('appointments.link_visible_minutes', 15)]) }}</p>
                            @else<p class="text-sm text-muted">{{ __('Görüşme bağlantısı daha sonra paylaşılacak.') }}</p>@endif
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-1 text-sm">
                                <a href="{{ route('panel.appointments.ics', $a) }}" class="text-brand underline">{{ __('Takvime ekle') }}</a>
                                @if ($a->canBeRescheduledByStudent())<a href="{{ url('/panel/randevularim?ertele='.$a->id) }}#yeni-randevu" class="text-brand underline">{{ __('Ertele') }}</a>@endif
                                <form method="POST" action="{{ url('/panel/randevularim/'.$a->id.'/iptal') }}" onsubmit="return confirm('{{ __('Randevu iptal edilsin mi? :h saatten az kaldıysa hakkınız iade edilmez.', ['h' => $cancelHours]) }}')">@csrf<button class="text-danger underline">{{ __('İptal et') }}</button></form>
                            </div>
                        </x-ui.card>
                    @empty<x-ui.empty :title="__('Yaklaşan randevunuz yok')" />@endforelse
                </div>
                @if ($upcoming->isNotEmpty())<p class="mt-2 text-xs text-muted">{{ __('İptal ve erteleme başlangıçtan :h saat öncesine kadar yapılabilir.', ['h' => $cancelHours]) }}</p>@endif
            </section>
            <section><h2 class="text-xl">{{ __('Görüşme haklarım') }}</h2>
                <div class="mt-3 space-y-3">@forelse ($credits as $c)
                    @php($used = $c->total - $c->remaining)
                    <x-ui.card class="space-y-2">
                        <div class="flex flex-wrap items-start justify-between gap-2"><p class="font-medium">{{ $c->package->title }}</p>
                            @if ($c->expires_at?->isPast())<x-ui.badge tone="neutral">{{ __('Süresi doldu') }}</x-ui.badge>@elseif ($c->remaining < 1)<x-ui.badge tone="neutral">{{ __('Tamamlandı') }}</x-ui.badge>@endif</div>
                        <x-ui.progress :value="$c->total ? $used * 100 / $c->total : 0" />
                        <p class="text-sm text-muted">{{ __(':r / :t hak kaldı', ['r' => $c->remaining, 't' => $c->total]) }}@if ($c->scheduled_count) · {{ __(':n planlı', ['n' => $c->scheduled_count]) }}@endif @if ($c->expires_at) · {{ __(':d tarihine kadar', ['d' => tr_date($c->expires_at)]) }}@endif</p>
                    </x-ui.card>
                    @empty<x-ui.empty :title="__('Görüşme hakkınız yok')"><x-ui.button :href="url('/danismanlik')">{{ __('Paketlere bak') }}</x-ui.button></x-ui.empty>@endforelse</div></section>
        </div>

        <section id="yeni-randevu" class="min-w-0 scroll-mt-24">
            <h2 class="text-xl">{{ $rescheduling ? __('Randevuyu ertele') : __('Yeni randevu') }}</h2>
            @if (! $credit && ! $rescheduling)<div class="mt-3"><x-ui.empty :title="__('Randevu için kullanılabilir hakkınız yok')" /></div>
            @elseif (! $instructor)<div class="mt-3"><x-ui.empty :title="__('Şu an müsait eğitmen yok')" /></div>
            @else
                <x-ui.card class="mt-3 space-y-4">
                    @if ($rescheduling)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-paper px-3 py-2 text-sm">
                            <span>{{ __('Şu anki saat') }}: <strong class="font-medium">{{ tr_date_long($rescheduling->starts_at) }} {{ $rescheduling->starts_at->format('H:i') }}</strong> · {{ $rescheduling->instructor->name }}</span>
                            <a href="{{ url('/panel/randevularim') }}" class="text-brand underline">{{ __('Vazgeç') }}</a>
                        </div>
                    @else
                        <form method="GET" class="grid gap-3 sm:grid-cols-2">
                            <x-ui.select name="kredi" :label="__('Paket')" :value="$credit->id" :options="$usable->mapWithKeys(fn ($c) => [$c->id => $c->package->title.' ('.$c->remaining.')'])->all()" onchange="this.form.submit()" />
                            <x-ui.select name="egitmen" :label="__('Eğitmen')" :value="$instructor->id" :options="$instructors->pluck('name', 'id')->all()" onchange="this.form.submit()" />
                        </form>
                    @endif

                    @if ($dayList->isEmpty())
                        <p class="text-sm text-muted">{{ __('Önümüzdeki günlerde müsait saat yok.') }}</p>
                    @else
                        <form method="POST" action="{{ $rescheduling ? route('panel.appointments.reschedule', $rescheduling) : url('/panel/randevularim') }}" class="space-y-4"
                              x-data="{ labels: @js($dayList->pluck('label', 'key')), day: @js($firstDay), time: '', get current() { return this.day ? { label: this.labels[this.day] } : null } }">
                            @csrf
                            @unless ($rescheduling)<input type="hidden" name="credit" value="{{ $credit->id }}"><input type="hidden" name="instructor" value="{{ $instructor->id }}">@endunless
                            <input type="hidden" name="start" :value="day && time ? day + ' ' + time : ''">

                            <fieldset><legend class="mb-2 text-sm font-medium">{{ __('Gün') }}</legend>
                                <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                                    @foreach ($dayList as $d)
                                        <button type="button" x-on:click="day = '{{ $d['key'] }}'; time = ''" :aria-pressed="day === '{{ $d['key'] }}'" aria-label="{{ $d['label'] }}"
                                                :class="day === '{{ $d['key'] }}' ? 'border-brand bg-brand text-white' : 'border-line-strong hover:border-ink'"
                                                class="flex w-16 shrink-0 flex-col items-center rounded-md border py-2 text-sm">
                                            <span class="text-xs">{{ $d['w'] }}</span><span class="text-lg font-semibold leading-tight">{{ $d['n'] }}</span><span class="text-xs">{{ $d['m'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </fieldset>

                            <fieldset><legend class="mb-2 text-sm font-medium">{{ __('Saat') }} <span class="font-normal text-muted" x-text="current ? '— ' + current.label : ''"></span></legend>
                                @foreach ($dayList as $d)
                                    <div class="flex flex-wrap gap-2" x-show="day === '{{ $d['key'] }}'" @if ($d['key'] !== $firstDay) x-cloak @endif>
                                        @foreach ($d['times'] as $t)
                                            <button type="button" x-on:click="time = '{{ $t }}'" :aria-pressed="day === '{{ $d['key'] }}' && time === '{{ $t }}'"
                                                    :class="time === '{{ $t }}' ? 'border-brand bg-brand text-white' : 'border-line-strong hover:border-ink'"
                                                    class="rounded-md border px-3 py-2 text-sm tabular-nums">{{ $t }}</button>
                                        @endforeach
                                    </div>
                                @endforeach
                            </fieldset>

                            @php($pkg = $credit?->package)
                            @if (! $rescheduling && $pkg && $pkg->cities())
                                <fieldset class="space-y-2" x-data="{ mode: '{{ $pkg->delivery?->allowsOnline() ? 'online' : 'in_person' }}' }">
                                    <legend class="mb-2 text-sm font-medium">{{ __('Görüşme şekli') }}</legend>
                                    <div class="flex flex-wrap gap-2">
                                        @if ($pkg->delivery?->allowsOnline())<label class="cursor-pointer"><input type="radio" name="mode" value="online" x-model="mode" class="peer sr-only"><span class="block rounded-md border border-line-strong px-3 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ __('Online') }}</span></label>@endif
                                        <label class="cursor-pointer"><input type="radio" name="mode" value="in_person" x-model="mode" class="peer sr-only"><span class="block rounded-md border border-line-strong px-3 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ __('Yüz yüze') }}</span></label>
                                    </div>
                                    <div x-show="mode === 'in_person'" class="max-w-xs"><x-ui.select name="location" :label="__('Şehir')" :options="array_combine($pkg->cities(), $pkg->cities())" :placeholder="__('Şehir seçin')" x-bind:required="mode === 'in_person'" /></div>
                                </fieldset>
                            @endif

                            <x-ui.button type="submit" x-bind:disabled="!time">{{ $rescheduling ? __('Yeni saati onayla') : __('Randevuyu onayla') }}</x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            @endif
        </section>
    </div>

    @if ($past->isNotEmpty())
        <h2 class="mt-10 text-xl">{{ __('Geçmiş') }}</h2>
        <div class="mt-3 space-y-2">@foreach ($past as $a)<x-ui.card padding="p-3" class="flex flex-wrap items-center justify-between gap-2 text-sm"><span>{{ tr_date($a->starts_at) }} {{ $a->starts_at->format('H:i') }} · {{ $a->instructor->name }}</span><x-ui.badge :tone="match ($a->status->value) { 'cancelled' => 'danger', 'completed' => 'success', 'no_show' => 'warning', default => 'neutral' }">{{ $a->status->label() }}</x-ui.badge></x-ui.card>@endforeach</div>
    @endif
</x-layouts.panel>
