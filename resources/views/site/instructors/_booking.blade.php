{{-- Eğitmen profili › Randevu al. Gerekli: $profile, $booking (InstructorBooking::forProfile) --}}
<section id="randevu" class="mt-12 scroll-mt-24" aria-labelledby="randevu-baslik">
    <h2 id="randevu-baslik" class="text-2xl">{{ __('Randevu al') }}</h2>
    @if (session('booking_error'))<x-ui.alert tone="danger" class="mt-4">{{ session('booking_error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mt-4">{{ $errors->first() }}</x-ui.alert>@endif

    @if ($booking['available'])
        @guest
            <x-ui.card class="mt-4 space-y-3">
                <p>{{ __(':name ile birebir görüşme için giriş yapın. Görüşme hakkınız varsa müsait gün ve saatleri burada görürsünüz.', ['name' => $profile->name]) }}</p>
                <div class="flex flex-wrap gap-2"><x-ui.button :href="url('/giris')">{{ __('Giriş yap') }}</x-ui.button><x-ui.button :href="url('/kayit')" variant="secondary">{{ __('Kayıt ol') }}</x-ui.button></div>
            </x-ui.card>
        @else
            @if ($booking['credits']->isEmpty())
                <x-ui.card class="mt-4">
                    <p>{{ __('Bu eğitmenle kullanabileceğiniz görüşme hakkınız yok.') }}@if ($booking['packages']->isNotEmpty()) {{ __('Aşağıdaki paketlerden birini alabilirsiniz.') }}@endif</p>
                </x-ui.card>
            @else
                @php($credit = $booking['credit'])
                <x-ui.card class="mt-4 space-y-4">
                    @if ($booking['credits']->count() > 1)
                        <form method="GET" action="{{ url('/egitmenler/'.$profile->slug) }}#randevu" class="max-w-md">
                            <x-ui.select name="hak" :label="__('Görüşme hakkı')" :value="$credit->id" onchange="this.form.submit()"
                                :options="$booking['credits']->mapWithKeys(fn ($c) => [$c->id => $c->title().' ('.$c->remaining.')'])->all()" />
                            <noscript><x-ui.button type="submit" size="sm" variant="secondary" class="mt-2">{{ __('Seç') }}</x-ui.button></noscript>
                        </form>
                    @endif
                    <p class="text-sm text-muted"><strong class="font-medium text-ink">{{ $credit->title() }}</strong> · {{ __(':r / :t hak kaldı', ['r' => $credit->remaining, 't' => $credit->total]) }} · {{ __(':m dk', ['m' => $credit->durationMinutes()]) }}@if ($credit->expires_at) · {{ __(':d tarihine kadar', ['d' => tr_date($credit->expires_at)]) }}@endif</p>
                    @if (empty($booking['days']))
                        <p class="text-sm text-muted">{{ __('Önümüzdeki günlerde müsait saat yok.') }}</p>
                    @else
                        <form method="POST" action="{{ route('instructors.book', $profile->slug) }}">
                            @csrf
                            <input type="hidden" name="credit" value="{{ $credit->id }}">
                            <x-site.slot-picker :days="$booking['days']" :selected="request('tarih')">
                                @if ($credit->cities())@include('site.booking._mode', ['credit' => $credit])@endif
                                <div><x-ui.button type="submit" x-bind:disabled="!time">{{ __('Randevuyu onayla') }}</x-ui.button></div>
                            </x-site.slot-picker>
                        </form>
                    @endif
                </x-ui.card>
            @endif
        @endguest
    @endif

    @if ($booking['courses']->isNotEmpty())
        <p class="mt-4 text-sm text-muted">{{ __('Birebir görüşme hakkı veren eğitimleri:') }}
            @foreach ($booking['courses'] as $c)<a href="{{ $c->publicUrl() }}" class="text-brand underline">{{ $c->title }}</a>@if (! $loop->last), @endif @endforeach
        </p>
    @endif

    @if ($booking['packages']->isNotEmpty())
        <h3 class="mt-8 text-xl">{{ __('Danışmanlık paketleri') }}</h3>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">@foreach ($booking['packages'] as $package)<x-site.package-card :package="$package" heading="h4" />@endforeach</div>
    @endif
</section>
