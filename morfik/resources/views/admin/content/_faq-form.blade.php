{{-- SSS formu (ekle / düzenle) --}}
@php($listId = 'sss-kategoriler-'.($f->id ?? 'yeni'))
<form method="POST" action="{{ $action }}" class="space-y-4">@csrf @if ($f->exists) @method('PUT') @endif
    <x-ui.input name="question" :label="__('Soru')" :value="$f->question" maxlength="255" required />
    <x-ui.textarea name="answer" :label="__('Yanıt')" rows="4" maxlength="5000" required>{{ $f->answer }}</x-ui.textarea>
    <div class="max-w-sm"><x-ui.input name="category" :label="__('Kategori')" :value="$f->category" maxlength="80" list="{{ $listId }}" :placeholder="__('Genel')" /></div>
    <datalist id="{{ $listId }}">@foreach ($groups as $g)<option value="{{ $g }}"></option>@endforeach</datalist>
    <div class="divide-y divide-line rounded-md border border-line px-4">
        <x-ui.switch name="is_published" :checked="$f->exists ? $f->is_published : true">{{ __('SSS sayfasında yayımla') }}</x-ui.switch>
        <x-ui.switch name="show_on_courses" :checked="(bool) $f->show_on_courses">{{ __('Kendi SSS\'si olmayan kurs ve etkinlik sayfalarında göster') }}</x-ui.switch>
    </div>
    <x-ui.button type="submit">{{ $f->exists ? __('Kaydet') : __('Soruyu ekle') }}</x-ui.button>
</form>
