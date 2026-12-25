{{-- 3 · Fiyat & Erişim --}}
@php($card = 'rounded-lg border border-line bg-surface p-4 shadow-card sm:p-6')
<section class="{{ $card }} space-y-4" aria-labelledby="kb-price">
    <h2 id="kb-price" class="text-base font-semibold">{{ __('Fiyatlandırma') }}</h2>
    <div class="grid max-w-md grid-cols-2 gap-2" role="radiogroup" aria-labelledby="kb-price">
        @foreach (['paid' => [__('Ücretli'), __('Sepet ve ödeme ile')], 'free' => [__('Ücretsiz'), __('Ödemesiz kayıt')]] as $value => [$label, $desc])
            <label class="cursor-pointer">
                <input type="radio" name="pricing" value="{{ $value }}" x-model="pricing" class="peer sr-only" @checked($cfg['pricing'] === $value)>
                <span class="block rounded-lg border-2 border-line p-3 peer-checked:border-brand peer-checked:bg-brand-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand/30"><strong class="block text-[0.95rem]">{{ $label }}</strong><span class="block text-xs text-muted">{{ $desc }}</span></span>
            </label>
        @endforeach
    </div>
    @error('pricing')<p class="text-sm text-danger">{{ $message }}</p>@enderror
    <div x-show="pricing === 'paid'" class="grid gap-4 sm:grid-cols-2">
        <x-ui.input name="price" :label="__('Fiyat (₺, KDV dahil)')" :value="$cfg['price']" x-model="price" inputmode="decimal" placeholder="0,00" />
        <x-ui.input name="compare_price" :label="__('Eski fiyat (₺)')" :value="$cfg['compare']" x-model="compare" inputmode="decimal" :placeholder="__('Üstü çizili gösterilir')" />
    </div>
</section>

@if ($course->hasCurriculum())
    <section class="{{ $card }} space-y-4" aria-labelledby="kb-access">
        <h2 id="kb-access" class="text-base font-semibold">{{ __('Erişim') }}</h2>
        <div class="max-w-xs"><x-ui.select name="access_months" :label="__('Erişim süresi')" :value="$course->access_months" :placeholder="__('Ömür boyu')" x-model="access"
            :options="collect(\App\Models\Course::ACCESS_MONTHS)->mapWithKeys(fn ($m) => [$m => __(':n ay', ['n' => $m])])->all()" /></div>
        @if (feature('membership_page'))<div class="max-w-md border-t border-line"><x-ui.switch name="in_subscription" :checked="$course->in_subscription">{{ __('Abonelik kapsamında') }}</x-ui.switch></div>@endif
    </section>
@endif

@if ($course->hasSessions())
    <section class="{{ $card }}" aria-labelledby="kb-capacity">
        <h2 id="kb-capacity" class="text-base font-semibold">{{ __('Kontenjan') }}</h2>
        <div class="mt-3 max-w-xs"><x-ui.input name="default_capacity" type="number" min="1" max="100000" :label="__('Yeni oturumlar için varsayılan kontenjan')" :value="$course->default_capacity" :placeholder="__('Sınırsız')" /></div>
    </section>
@endif

@if (feature('appointments'))
    @php($meetN = (int) old('meeting_credits', $course->meeting_credits ?? 0))
    <section class="{{ $card }} space-y-4" aria-labelledby="kb-meetings" x-data="{ meetings: {{ $meetN }} }">
        <div>
            <h2 id="kb-meetings" class="text-base font-semibold">{{ __('Birebir görüşme hakkı') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Eğitime erişen öğrenci bu kadar online görüşme hakkı alır.') }}</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.select name="meeting_credits" :label="__('Görüşme sayısı')" :value="$meetN" x-model.number="meetings"
                :options="collect(range(0, 10))->mapWithKeys(fn ($n) => [$n => $n ? __(':n görüşme', ['n' => $n]) : __('Yok')])->all()" />
            <div x-show="meetings > 0" @if (! $meetN) x-cloak @endif>
                <x-ui.input name="meeting_minutes" type="number" min="15" max="240" step="5" :label="__('Süre (dk)')" :value="old('meeting_minutes', $course->meeting_minutes ?? 60)" />
            </div>
            <div x-show="meetings > 0" @if (! $meetN) x-cloak @endif>
                <x-ui.select name="meeting_instructors" :label="__('Görüşme yapılacak eğitmen')" :value="old('meeting_instructors', $course->meeting_instructors?->value ?? 'all')" :options="\App\Enums\MeetingInstructorScope::options()" />
            </div>
            <div x-show="meetings > 0" @if (! $meetN) x-cloak @endif>
                <x-ui.input name="meeting_validity_days" type="number" min="1" max="1000" :label="__('Geçerlilik (gün)')" :value="old('meeting_validity_days', $course->meeting_validity_days)" :placeholder="__('Süresiz')" />
            </div>
        </div>    </section>
@endif

@if ($isAdmin)
    <section class="{{ $card }}" aria-labelledby="kb-shares">
        <h2 id="kb-shares" class="mb-3 text-base font-semibold">{{ __('Paylar') }}</h2>
        @include('admin._shares', ['model' => $course])
        @if ($courseInstructors->count() > 1)
            @php($equal = $courseInstructors->every(fn ($u) => $u->pivot->share_pct === null))
            <div class="mt-5 space-y-2 border-t border-line pt-4">
                <input type="hidden" name="instructor_shares_present" value="1">
                <p class="text-sm font-medium">{{ __('Eğitmen payının bölüşümü (%)') }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($courseInstructors as $person)
                        <x-ui.input :name="'instructor_shares['.$person->id.']'" type="number" min="0" max="100" :label="$person->name.($loop->first ? ' · '.__('Sorumlu') : '')"
                            :value="old('instructor_shares.'.$person->id, $person->pivot->share_pct)" :placeholder="__('Eşit')" />
                    @endforeach
                </div>
                <p class="text-xs text-muted">{{ $equal ? __('Şu an eşit bölünüyor.') : __('Toplam 100 olmalı; hepsini boşaltırsanız eşit bölünür.') }}</p>
                @error('instructor_shares')<p class="text-sm text-danger">{{ $message }}</p>@enderror
            </div>
        @endif
    </section>
@endif
