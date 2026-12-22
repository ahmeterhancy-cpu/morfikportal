<x-layouts.panel :title="__('Randevularım')">
    <h1 class="text-3xl">{{ __('Randevularım') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('booking_error'))<x-ui.alert tone="danger" class="mt-4">{{ session('booking_error') }}</x-ui.alert>@endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="space-y-6">
            <section><h2 class="text-xl">{{ __('Yaklaşan randevular') }}</h2>
                <div class="mt-3 space-y-3">
                    @forelse ($upcoming as $a)
                        <x-ui.card class="space-y-2">
                            <p class="font-medium">{{ tr_date_long($a->starts_at) }} · {{ $a->starts_at->format('H:i') }}–{{ $a->ends_at->format('H:i') }}</p>
                            <p class="text-sm text-muted">{{ $a->instructor->name }} · {{ $a->mode === 'in_person' ? __('Yüz yüze').($a->location ? ' ('.$a->location.')' : '') : __('Online') }}</p>
                            @if ($a->mode === 'in_person')<p class="text-sm text-muted">{{ __('Görüşme adresi size ayrıca bildirilecek.') }}</p>
                            @elseif ($a->linkVisible())<x-ui.button :href="$a->meeting_url" target="_blank" size="sm">{{ __('Görüşmeye katıl') }}</x-ui.button>
                            @elseif ($a->meeting_url)<p class="text-sm text-muted">{{ __('Görüşme bağlantısı başlamadan :n dk önce burada görünür.', ['n' => setting('appointments.link_visible_minutes', 15)]) }}</p>
                            @else<p class="text-sm text-muted">{{ __('Görüşme bağlantısı daha sonra paylaşılacak.') }}</p>@endif
                            <form method="POST" action="{{ url('/panel/randevularim/'.$a->id.'/iptal') }}" onsubmit="return confirm('{{ __('Randevu iptal edilsin mi? :h saatten az kaldıysa hakkınız iade edilmez.', ['h' => setting('appointments.cancel_hours', 24)]) }}')">@csrf<button class="text-sm text-danger underline">{{ __('İptal et') }}</button></form>
                        </x-ui.card>
                    @empty<x-ui.empty :title="__('Yaklaşan randevunuz yok')" />@endforelse
                </div></section>
            <section><h2 class="text-xl">{{ __('Görüşme haklarım') }}</h2>
                <div class="mt-3 space-y-3">@forelse ($credits as $c)<x-ui.card><p class="font-medium">{{ $c->package->title }}</p><p class="text-sm text-muted">{{ __(':r / :t hak kaldı', ['r' => $c->remaining, 't' => $c->total]) }}@if ($c->expires_at) · {{ __(':d tarihine kadar', ['d' => tr_date($c->expires_at)]) }}@endif</p></x-ui.card>
                    @empty<x-ui.empty :title="__('Görüşme hakkınız yok')"><x-ui.button :href="url('/danismanlik')">{{ __('Paketlere bak') }}</x-ui.button></x-ui.empty>@endforelse</div></section>
        </div>

        <section>
            <h2 class="text-xl">{{ __('Yeni randevu') }}</h2>
            @if (! $credit)<div class="mt-3"><x-ui.empty :title="__('Randevu için kullanılabilir hakkınız yok')" /></div>
            @elseif (! $instructor)<div class="mt-3"><x-ui.empty :title="__('Şu an müsait eğitmen yok')" /></div>
            @else
                <x-ui.card class="mt-3 space-y-4">
                    <form method="GET" class="grid gap-3 sm:grid-cols-2">
                        <x-ui.select name="kredi" :label="__('Paket')" :value="$credit->id" :options="$usable->mapWithKeys(fn ($c) => [$c->id => $c->package->title.' ('.$c->remaining.')'])->all()" onchange="this.form.submit()" />
                        <x-ui.select name="egitmen" :label="__('Eğitmen')" :value="$instructor->id" :options="$instructors->pluck('name', 'id')->all()" onchange="this.form.submit()" />
                    </form>
                    <div><p class="mb-2 text-sm font-medium">{{ __('Tarih seçin') }}</p>
                        <div class="flex flex-wrap gap-2">@forelse ($days as $d)@php($dt = \Illuminate\Support\Carbon::parse($d))<a href="{{ url('/panel/randevularim?kredi='.$credit->id.'&egitmen='.$instructor->id.'&tarih='.$d) }}" @class(['rounded-md border px-3 py-2 text-sm', 'border-brand bg-brand text-white' => $date?->format('Y-m-d') === $d, 'border-line-strong hover:border-ink' => $date?->format('Y-m-d') !== $d])>{{ $dt->translatedFormat('D j M') }}</a>@empty<p class="text-sm text-muted">{{ __('Önümüzdeki günlerde müsait saat yok.') }}</p>@endforelse</div></div>
                    @if ($date)
                        <div><p class="mb-2 text-sm font-medium">{{ __('Saat seçin') }} — {{ tr_date_long($date) }}</p>
                            <form method="POST" action="{{ url('/panel/randevularim') }}" class="space-y-3">@csrf
                                <input type="hidden" name="credit" value="{{ $credit->id }}"><input type="hidden" name="instructor" value="{{ $instructor->id }}">
                                <div class="flex flex-wrap gap-2">@forelse ($slots as $slot)<label class="cursor-pointer"><input type="radio" name="start" value="{{ $slot->format('Y-m-d H:i') }}" class="peer sr-only" required><span class="block rounded-md border border-line-strong px-3 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ $slot->format('H:i') }}</span></label>@empty<p class="text-sm text-muted">{{ __('Bu gün için müsait saat kalmadı.') }}</p>@endforelse</div>
                                @php($pkg = $credit->package)
                                @if ($slots && $pkg->cities())
                                    <fieldset class="space-y-2" x-data="{ mode: '{{ $pkg->delivery?->allowsOnline() ? 'online' : 'in_person' }}' }">
                                        <legend class="mb-2 text-sm font-medium">{{ __('Görüşme şekli') }}</legend>
                                        <div class="flex flex-wrap gap-2">
                                            @if ($pkg->delivery?->allowsOnline())<label class="cursor-pointer"><input type="radio" name="mode" value="online" x-model="mode" class="peer sr-only"><span class="block rounded-md border border-line-strong px-3 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white">{{ __('Online') }}</span></label>@endif
                                            <label class="cursor-pointer"><input type="radio" name="mode" value="in_person" x-model="mode" class="peer sr-only"><span class="block rounded-md border border-line-strong px-3 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white">{{ __('Yüz yüze') }}</span></label>
                                        </div>
                                        <div x-show="mode === 'in_person'" class="max-w-xs"><x-ui.select name="location" :label="__('Şehir')" :options="array_combine($pkg->cities(), $pkg->cities())" :placeholder="__('Şehir seçin')" x-bind:required="mode === 'in_person'" /></div>
                                    </fieldset>
                                @endif
                                @if ($slots)<x-ui.button type="submit">{{ __('Randevuyu onayla') }}</x-ui.button>@endif
                            </form></div>
                    @endif
                </x-ui.card>
            @endif
        </section>
    </div>

    @if ($past->isNotEmpty())
        <h2 class="mt-10 text-xl">{{ __('Geçmiş') }}</h2>
        <div class="mt-3 space-y-2">@foreach ($past as $a)<x-ui.card padding="p-3" class="flex items-center justify-between text-sm"><span>{{ tr_date($a->starts_at) }} {{ $a->starts_at->format('H:i') }} · {{ $a->instructor->name }}</span><x-ui.badge :tone="$a->status->value === 'cancelled' ? 'danger' : 'neutral'">{{ $a->status->label() }}</x-ui.badge></x-ui.card>@endforeach</div>
    @endif
</x-layouts.panel>
