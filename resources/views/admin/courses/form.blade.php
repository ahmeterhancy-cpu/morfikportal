@php($exists = $course->exists)
@php($isOnline = $type === 'online')
@php($base = $isOnline ? 'courses' : 'events')
@php($isAdmin = auth()->user()->hasRole('yonetici'))
@php($field = 'block w-full h-11 rounded-md border border-line-strong bg-surface px-3.5 text-base placeholder:text-muted/70 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none')
@php($listRows = fn ($name) => collect(old($name, $course->{$name} ?? []))->values()->map(fn ($v, $i) => ['id' => $i + 1, 'v' => (string) $v])->all())
@php($faqRows = collect(old('faq', $course->faq ?? []))->values()->map(fn ($r, $i) => ['id' => $i + 1, 'q' => (string) ($r['q'] ?? ''), 'a' => (string) ($r['a'] ?? '')])->all())
<x-layouts.admin :title="$exists ? $course->title : ($isOnline ? __('Yeni kurs') : __('Yeni etkinlik'))">
    @if ($exists)@include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'genel'])@endif
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ __('Formda hatalar var, lütfen kontrol edin.') }}</x-ui.alert>@endif

    <form method="POST" enctype="multipart/form-data" action="{{ $exists ? route('admin.'.$base.'.update', $course) : route('admin.'.$base.'.store') }}" class="grid max-w-6xl gap-6 lg:grid-cols-3">
        @csrf @if ($exists) @method('PUT') @endif
        <div class="min-w-0 space-y-8 lg:col-span-2">
            <x-admin.section :title="__('Temel bilgiler')" icon="book" id="temel">
                <div class="space-y-4">
                    <x-ui.input name="title" :label="__('Başlık')" :value="$course->title" required />
                    <x-ui.input name="slug" :label="__('Adres')" :value="$course->slug" :placeholder="__('Boşsa başlıktan üretilir')" />
                    <x-ui.textarea name="summary" :label="__('Kısa özet')" rows="2">{{ $course->summary }}</x-ui.textarea>
                    <x-ui.textarea name="description" :label="__('Açıklama (HTML)')" rows="10">{{ $course->description }}</x-ui.textarea>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select name="category_id" :label="__('Kategori')" :value="$course->category_id" :options="$categories" :placeholder="__('Seçin')" />
                        @if ($isAdmin)<x-ui.select name="instructor_id" :label="__('Eğitmen')" :value="$course->instructor_id" :options="$instructors" :placeholder="__('Seçin')" />@endif
                        @if ($isOnline)
                            <x-ui.select name="level" :label="__('Seviye')" :value="$course->level" :options="['baslangic' => __('Başlangıç'), 'orta' => __('Orta'), 'ileri' => __('İleri')]" :placeholder="__('Belirtilmemiş')" />
                            <x-ui.input name="duration_minutes" type="number" min="0" :label="__('Toplam süre (dk)')" :value="$course->duration_minutes" />
                        @else
                            <x-ui.input name="location" :label="__('Genel mekân')" :value="$course->location" />
                            <div class="sm:col-span-2"><input type="hidden" name="is_live_online" value="0"><x-ui.checkbox name="is_live_online" :checked="old('is_live_online', $course->is_live_online)">{{ __('Canlı online eğitim (Zoom vb.)') }}</x-ui.checkbox></div>
                        @endif
                    </div>
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Tanıtım')" icon="star" id="tanitim">
                <div class="space-y-6">
                    <x-ui.input name="intro_video_url" type="url" :label="__('Tanıtım videosu')" :value="$course->intro_video_url" placeholder="https://www.youtube.com/watch?v=…" :hint="__('YouTube, Vimeo veya Bunny bağlantısı')" />

                    @foreach (['outcomes' => [__('Neler öğreneceksiniz'), __('Örn. Temel kavramları uygulamada kullanmak')], 'requirements' => [__('Gereksinimler'), __('Örn. Ön bilgi gerekmez')]] as $name => [$label, $ph])
                        <div x-data="{ rows: @js($listRows($name)), next: 1000, add() { if (this.rows.length < 20) { this.rows.push({ id: this.next++, v: '' }); this.$nextTick(() => this.$el.querySelector('[data-row]:last-of-type input')?.focus()) } } }">
                            <p class="mb-1.5 text-sm font-medium">{{ $label }} <span class="font-normal text-muted" x-text="`(${rows.length}/20)`"></span></p>
                            <div class="space-y-2">
                                <template x-for="(row, i) in rows" :key="row.id">
                                    <div class="flex gap-2" data-row>
                                        <input type="text" :name="`{{ $name }}[${i}]`" x-model="row.v" maxlength="300" class="{{ $field }} min-w-0" placeholder="{{ $ph }}" aria-label="{{ $label }}">
                                        <button type="button" class="grid size-11 shrink-0 place-items-center rounded-md border border-line-strong text-muted hover:border-danger hover:text-danger" x-on:click="rows.splice(i, 1)" aria-label="{{ __('Satırı kaldır') }}"><x-layouts.icon name="x" class="size-4" /></button>
                                    </div>
                                </template>
                            </div>
                            <button type="button" class="mt-2 text-sm font-medium text-brand hover:underline disabled:text-muted disabled:no-underline" x-on:click="add()" :disabled="rows.length >= 20">+ {{ __('Satır ekle') }}</button>
                            @if ($errors->has($name) || $errors->has($name.'.*'))<p class="mt-1.5 text-sm text-danger">{{ $errors->first($name) ?: $errors->first($name.'.*') }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Sık sorulan sorular')" icon="help" id="sss">
                <div x-data="{ rows: @js($faqRows), next: 1000, add() { if (this.rows.length < 30) this.rows.push({ id: this.next++, q: '', a: '' }) } }">
                    <div class="space-y-3">
                        <template x-for="(row, i) in rows" :key="row.id">
                            <div class="rounded-md border border-line p-3">
                                <div class="flex gap-2">
                                    <input type="text" :name="`faq[${i}][q]`" x-model="row.q" maxlength="300" class="{{ $field }} min-w-0" placeholder="{{ __('Soru') }}" aria-label="{{ __('Soru') }}">
                                    <button type="button" class="grid size-11 shrink-0 place-items-center rounded-md border border-line-strong text-muted hover:border-danger hover:text-danger" x-on:click="rows.splice(i, 1)" aria-label="{{ __('Soruyu kaldır') }}"><x-layouts.icon name="x" class="size-4" /></button>
                                </div>
                                <textarea :name="`faq[${i}][a]`" x-model="row.a" rows="2" maxlength="3000" class="mt-2 block w-full rounded-md border border-line-strong bg-surface px-3.5 py-2.5 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none" placeholder="{{ __('Cevap') }}" aria-label="{{ __('Cevap') }}"></textarea>
                            </div>
                        </template>
                    </div>
                    <p x-show="!rows.length" class="text-sm text-muted">{{ __('Henüz soru yok.') }}</p>
                    <button type="button" class="mt-3 text-sm font-medium text-brand hover:underline disabled:text-muted disabled:no-underline" x-on:click="add()" :disabled="rows.length >= 30">+ {{ __('Soru ekle') }}</button>
                    @if ($errors->has('faq') || $errors->has('faq.*'))<p class="mt-1.5 text-sm text-danger">{{ $errors->first('faq') ?: $errors->first('faq.*') }}</p>@endif
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Arama motoru')" icon="layout" id="seo">
                <div class="space-y-4">
                    <x-ui.input name="seo_title" :label="__('SEO başlığı')" :value="$course->seo_title" />
                    <x-ui.textarea name="seo_description" :label="__('SEO açıklaması')" rows="2">{{ $course->seo_description }}</x-ui.textarea>
                </div>
            </x-admin.section>
        </div>

        <div class="min-w-0 space-y-8">
            <x-admin.section :title="__('Yayın')" icon="calendar" id="yayin">
                <div class="space-y-4">
                    <x-ui.select name="status" :label="__('Durum')" :value="$course->status?->value" :options="\App\Enums\CourseStatus::options()" />
                    <x-ui.input name="published_at" type="datetime-local" :label="__('Yayın tarihi')" :value="$course->published_at?->format('Y-m-d\TH:i')" :hint="__('İleri tarih: o ana kadar sitede görünmez')" />
                    @if ($course->isScheduled())<x-ui.badge tone="brand">{{ __('Planlı: :d', ['d' => $course->published_at->format('d.m.Y H:i')]) }}</x-ui.badge>@endif
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Fiyat ve erişim')" icon="wallet" id="fiyat">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.input name="price" :label="__('Fiyat (₺)')" :value="$exists ? number_format($course->price / 100, 2, ',', '.') : ''" inputmode="decimal" required />
                        <x-ui.input name="compare_price" :label="__('Eski fiyat (₺)')" :value="$course->compare_price ? number_format($course->compare_price / 100, 2, ',', '.') : ''" inputmode="decimal" />
                    </div>
                    @if ($isOnline)
                        <x-ui.select name="access_months" :label="__('Erişim süresi')" :value="$course->access_months" :placeholder="__('Ömür boyu')" :options="collect(\App\Models\Course::ACCESS_MONTHS)->mapWithKeys(fn ($m) => [$m => __(':n ay', ['n' => $m])])->all()" />
                        <x-ui.select name="prerequisite_course_id" :label="__('Ön koşul kurs')" :value="$course->prerequisite_course_id" :placeholder="__('Yok')" :options="$prerequisites" />
                    @endif
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Kapak görseli')" icon="file" id="kapak">
                <div class="space-y-3">
                    @if ($course->cover_path)<img src="{{ upload_url($course->cover_path) }}" alt="" class="aspect-[16/10] w-full rounded-md object-cover">@endif
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="block w-full min-w-0 text-sm" aria-label="{{ __('Kapak görseli') }}">
                    @error('cover')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                </div>
            </x-admin.section>

            @if ($isAdmin)
                <x-admin.section :title="__('Paylar')" icon="percent" id="paylar">@include('admin._shares', ['model' => $course])</x-admin.section>
            @endif

            <x-admin.section :title="__('Seçenekler')" icon="settings" id="secenekler">
                <div class="space-y-3">
                    <x-ui.checkbox name="is_featured" :checked="$course->is_featured">{{ __('Ana sayfada öne çıkar') }}</x-ui.checkbox>
                    @if ($isOnline && feature('certificates'))<x-ui.checkbox name="certificate_enabled" :checked="$course->certificate_enabled">{{ __('Tamamlama sertifikası ver') }}</x-ui.checkbox>@endif
                    @if (feature('certificates'))<x-ui.select name="certificate_template_id" :label="__('Sertifika şablonu')" :value="$course->certificate_template_id" :placeholder="__('Varsayılan şablon')" :options="\App\Models\CertificateTemplate::options()" />@endif
                    @if ($isOnline && feature('membership_page'))<x-ui.checkbox name="in_subscription" :checked="$course->in_subscription">{{ __('Abonelik kapsamında') }}</x-ui.checkbox>@endif
                </div>
            </x-admin.section>

            <div class="flex flex-wrap gap-3 rounded-lg border border-line bg-surface p-3 shadow-card lg:sticky lg:bottom-4">
                <x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button>
                @if ($exists && $course->isPubliclyVisible())<x-ui.button :href="$course->publicUrl()" variant="secondary" target="_blank" rel="noopener">{{ __('Sayfayı gör') }}</x-ui.button>@endif
            </div>
        </div>
    </form>

    @can('delete', $course)@if ($exists)
        <form method="POST" action="{{ route('admin.'.$base.'.destroy', $course) }}" class="mt-10 max-w-6xl border-t border-line pt-6" onsubmit="return confirm(@js(__('Çöpe taşınsın mı? Satın alımlar ve erişimler korunur.')))">
            @csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Çöpe at') }}</x-ui.button>
        </form>
    @endif @endcan
</x-layouts.admin>
