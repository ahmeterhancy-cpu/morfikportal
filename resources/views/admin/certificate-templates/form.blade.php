@php($exists = $template->exists)
@php($tokens = ['ad_soyad' => __('Ad soyad'), 'kurs' => __('Eğitim adı'), 'tarih' => __('Veriliş tarihi'), 'sure' => __('Eğitim süresi'), 'egitmen' => __('Eğitmen'), 'numara' => __('Sertifika no'), 'kod' => __('Doğrulama kodu')])
@php($previewUrl = route('admin.certificate-templates.preview-draft', $exists ? ['sablon' => $template->id] : []))
<x-layouts.admin :title="$exists ? $template->name : __('Yeni sertifika şablonu')" :subtitle="__('Sertifika şablonu')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.certificate-templates.index')" size="sm" variant="secondary">{{ __('Tüm şablonlar') }}</x-ui.button>
    </x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <form id="tpl-form" method="POST" enctype="multipart/form-data" action="{{ $exists ? route('admin.certificate-templates.update', $template) : route('admin.certificate-templates.store') }}" class="grid max-w-6xl gap-6 lg:grid-cols-3"
        x-data="{ target: null, insert(token) { const el = this.target || this.$refs.body; const s = el.selectionStart ?? el.value.length; const e = el.selectionEnd ?? s; el.value = el.value.slice(0, s) + token + el.value.slice(e); el.focus(); el.selectionStart = el.selectionEnd = s + token.length; } }">
        @csrf @if ($exists) @method('PUT') @endif

        <div class="min-w-0 space-y-8 lg:col-span-2">
            <x-admin.section :title="__('Metinler')" icon="type" id="metinler">
                <div class="space-y-4">
                    <x-ui.input name="name" :label="__('Şablon adı')" :value="$template->name" required maxlength="120" />
                    <x-ui.input name="title" :label="__('Başlık')" :value="$template->title" required maxlength="160" x-on:focus="target = $el" />
                    <x-ui.textarea name="intro_text" :label="__('İsmin üstündeki metin')" rows="2" maxlength="500" x-on:focus="target = $el">{{ $template->intro_text }}</x-ui.textarea>
                    <x-ui.textarea name="body_text" :label="__('İsmin altındaki metin')" rows="3" maxlength="2000" x-ref="body" x-on:focus="target = $el">{{ $template->body_text }}</x-ui.textarea>
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Yer tutucu ekle') }}">
                        <span class="mr-1 text-xs text-muted">{{ __('Ekle:') }}</span>
                        @foreach ($tokens as $key => $label)
                            <button type="button" class="rounded-md border border-line bg-paper px-2 py-0.5 font-mono text-xs text-ink hover:border-brand hover:text-brand" title="{{ $label }}" x-on:click="insert('{{ '{'.$key.'}' }}')">{{ '{'.$key.'}' }}</button>
                        @endforeach
                    </div>
                </div>
            </x-admin.section>

            <x-admin.section :title="__('İmzalar')" icon="award" id="imzalar">
                <div class="grid gap-6 sm:grid-cols-2">
                    @foreach ([1, 2] as $i)
                        @php($sig = $template->{"signer{$i}_signature_path"})
                        <div class="min-w-0 space-y-3">
                            <p class="text-sm font-medium">{{ __(':n. imzacı', ['n' => $i]) }}</p>
                            <x-ui.input name="signer{{ $i }}_name" :label="__('Ad soyad')" :value="$template->{'signer'.$i.'_name'}" maxlength="120" />
                            <x-ui.input name="signer{{ $i }}_title" :label="__('Unvan')" :value="$template->{'signer'.$i.'_title'}" maxlength="120" />
                            <div>
                                <x-ui.label for="sig-{{ $i }}">{{ __('İmza görseli (PNG, JPG)') }}</x-ui.label>
                                @if ($sig)<img src="{{ upload_url($sig) }}" alt="" class="mb-2 h-12 max-w-full rounded border border-line bg-surface object-contain p-1">@endif
                                <input id="sig-{{ $i }}" type="file" name="signer{{ $i }}_signature" accept="image/png,image/jpeg" class="block w-full min-w-0 text-sm">
                                @error('signer'.$i.'_signature')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                                @if ($sig)<x-ui.checkbox name="remove_signer{{ $i }}_signature" class="mt-2">{{ __('İmza görselini kaldır') }}</x-ui.checkbox>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-admin.section>
        </div>

        <div class="min-w-0 space-y-8">
            <x-admin.section :title="__('Görünüm')" icon="layout" id="gorunum">
                <div class="space-y-4">
                    <x-ui.select name="layout" :label="__('Yerleşim')" :value="$template->layout?->value" :options="\App\Enums\CertificateLayout::options()" />
                    <x-ui.select name="orientation" :label="__('Yön')" :value="$template->orientation?->value" :options="\App\Enums\CertificateOrientation::options()" />
                    @foreach (['primary_color' => __('Ana renk'), 'accent_color' => __('İsim rengi')] as $field => $label)
                        @php($current = old($field, $template->{$field}?->value))
                        <fieldset>
                            <legend class="mb-1.5 text-[0.8125rem]">{{ $label }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach (\App\Enums\CertificateColor::cases() as $color)
                                    <label class="cursor-pointer" title="{{ $color->label() }}">
                                        <input type="radio" name="{{ $field }}" value="{{ $color->value }}" class="peer sr-only" @checked($current === $color->value)>
                                        <span class="block size-8 rounded-full {{ $color->swatchClass() }} ring-ink ring-offset-2 peer-checked:ring-2 peer-focus-visible:ring-2" aria-hidden="true"></span>
                                        <span class="sr-only">{{ $color->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error($field)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                        </fieldset>
                    @endforeach
                    <div class="divide-y divide-line">
                        <x-ui.switch name="show_logo" :checked="$template->show_logo">{{ __('Logoyu göster') }}</x-ui.switch>
                        <x-ui.switch name="show_qr" :checked="$template->show_qr">{{ __('Doğrulama QR kodunu göster') }}</x-ui.switch>
                    </div>
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Arka plan')" icon="file" id="arka-plan">
                <div class="space-y-3">
                    @if ($template->background_path)<img src="{{ upload_url($template->background_path) }}" alt="" class="w-full rounded-md border border-line object-cover">@endif
                    <input type="file" name="background" accept="image/png,image/jpeg" class="block w-full min-w-0 text-sm" aria-label="{{ __('Arka plan görseli') }}">
                    @error('background')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                    @if ($template->background_path)<x-ui.checkbox name="remove_background">{{ __('Arka planı kaldır') }}</x-ui.checkbox>@endif
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Önizleme')" icon="award" id="onizleme">
                <div class="space-y-3">
                    <x-ui.select name="preview_course_id" :label="__('Örnek eğitim')" :value="$previewCourseId" :placeholder="__('Örnek veri')" :options="$courses" />
                    <x-ui.button type="submit" variant="secondary" class="w-full" formaction="{{ $previewUrl }}" formtarget="_blank" formnovalidate>{{ __('Önizle (PDF)') }}</x-ui.button>
                </div>
            </x-admin.section>

            @if ($exists)
                <p class="text-sm text-muted">
                    @if ($template->is_default){{ __('Bu şablon varsayılan: şablon seçilmemiş tüm kurs ve etkinliklerde kullanılır.') }}@else{{ __(':n kurs veya etkinlikte seçili.', ['n' => $template->courses()->count()]) }}@endif
                </p>
            @endif
        </div>

        <div class="flex flex-wrap gap-3 rounded-lg border border-line bg-surface p-3 shadow-card lg:sticky lg:bottom-4 lg:col-span-3">
            <x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button>
            <x-ui.button type="submit" variant="secondary" formaction="{{ $previewUrl }}" formtarget="_blank" formnovalidate>{{ __('Önizle') }}</x-ui.button>
            @if ($exists && ! $template->is_default)
                <x-ui.button type="submit" variant="ghost" form="tpl-default">{{ __('Varsayılan yap') }}</x-ui.button>
                @unless ($template->deleteBlocker())<button type="submit" form="tpl-delete" class="px-3 text-sm text-danger hover:underline">{{ __('Sil') }}</button>@endunless
            @endif
        </div>
    </form>

    @if ($exists)
        <form id="tpl-default" method="POST" action="{{ route('admin.certificate-templates.default', $template) }}" class="hidden">@csrf</form>
        <form id="tpl-delete" method="POST" action="{{ route('admin.certificate-templates.destroy', $template) }}" class="hidden" onsubmit="return confirm('{{ __('Şablon silinsin mi?') }}')">@csrf @method('DELETE')</form>
    @endif
</x-layouts.admin>
