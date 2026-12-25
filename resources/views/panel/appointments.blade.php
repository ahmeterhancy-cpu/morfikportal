@php($cancelHours = (int) setting('appointments.cancel_hours', 24))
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
                        <div class="flex flex-wrap items-start justify-between gap-2"><p class="min-w-0 break-words font-medium">{{ $c->title() }}</p>
                            @if ($c->expires_at?->isPast())<x-ui.badge tone="neutral">{{ __('Süresi doldu') }}</x-ui.badge>@elseif ($c->remaining < 1)<x-ui.badge tone="neutral">{{ __('Tamamlandı') }}</x-ui.badge>@elseif ($c->isCourseCredit())<x-ui.badge tone="brand">{{ __('Eğitimle') }}</x-ui.badge>@endif</div>
                        <x-ui.progress :value="$c->total ? $used * 100 / $c->total : 0" />
                        <p class="text-sm text-muted">{{ __(':r / :t hak kaldı', ['r' => $c->remaining, 't' => $c->total]) }} · {{ __(':m dk', ['m' => $c->durationMinutes()]) }}@if ($c->scheduled_count) · {{ __(':n planlı', ['n' => $c->scheduled_count]) }}@endif @if ($c->expires_at) · {{ __(':d tarihine kadar', ['d' => tr_date($c->expires_at)]) }}@endif</p>
                        @if ($c->isUsable() && ! $rescheduling && $c->id !== $credit?->id)<a href="{{ url('/panel/randevularim?kredi='.$c->id) }}#yeni-randevu" class="text-sm text-brand underline">{{ __('Bu hakla randevu al') }}</a>@endif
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
                            <x-ui.select name="kredi" :label="__('Görüşme hakkı')" :value="$credit->id" :options="$usable->mapWithKeys(fn ($c) => [$c->id => $c->title().' ('.$c->remaining.')'])->all()" onchange="this.form.submit()" />
                            <x-ui.select name="egitmen" :label="__('Eğitmen')" :value="$instructor->id" :options="$instructors->pluck('name', 'id')->all()" onchange="this.form.submit()" />
                        </form>
                    @endif

                    @if (empty($days))
                        <p class="text-sm text-muted">{{ __('Önümüzdeki günlerde müsait saat yok.') }}</p>
                    @else
                        <form method="POST" action="{{ $rescheduling ? route('panel.appointments.reschedule', $rescheduling) : url('/panel/randevularim') }}">
                            @csrf
                            @unless ($rescheduling)<input type="hidden" name="credit" value="{{ $credit->id }}"><input type="hidden" name="instructor" value="{{ $instructor->id }}">@endunless
                            <x-site.slot-picker :days="$days" :selected="$requestedDate">
                                @if (! $rescheduling && $credit && $credit->cities())@include('site.booking._mode', ['credit' => $credit])@endif
                                <x-ui.button type="submit" x-bind:disabled="!time">{{ $rescheduling ? __('Yeni saati onayla') : __('Randevuyu onayla') }}</x-ui.button>
                            </x-site.slot-picker>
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
