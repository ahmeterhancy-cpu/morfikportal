@php($exists = $course->exists)
@php($isOnline = $type === 'online')
@php($base = $isOnline ? 'courses' : 'events')
<x-layouts.admin :title="$exists ? $course->title : ($isOnline ? __('Yeni kurs') : __('Yeni etkinlik'))">
    @if ($exists)@include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'genel'])@endif
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ __('Formda hatalar var, lütfen kontrol edin.') }}</x-ui.alert>@endif

    <form method="POST" enctype="multipart/form-data" action="{{ $exists ? route('admin.'.$base.'.update', $course) : route('admin.'.$base.'.store') }}" class="grid max-w-5xl gap-6 lg:grid-cols-3">
        @csrf @if ($exists) @method('PUT') @endif
        <div class="space-y-5 lg:col-span-2">
            <x-ui.card class="space-y-4">
                <x-ui.input name="title" :label="__('Başlık')" :value="$course->title" required />
                <x-ui.input name="slug" :label="__('Adres (boşsa başlıktan üretilir)')" :value="$course->slug" />
                <x-ui.textarea name="summary" :label="__('Kısa özet')" rows="2">{{ $course->summary }}</x-ui.textarea>
                <x-ui.textarea name="description" :label="__('Açıklama (HTML: p, ul, ol, h2-h4, a, strong, em)')" rows="12">{{ $course->description }}</x-ui.textarea>
            </x-ui.card>
            <x-ui.card class="space-y-4">
                <h2 class="text-lg">{{ __('Arama motoru') }}</h2>
                <x-ui.input name="seo_title" :label="__('SEO başlığı')" :value="$course->seo_title" />
                <x-ui.textarea name="seo_description" :label="__('SEO açıklaması')" rows="2">{{ $course->seo_description }}</x-ui.textarea>
            </x-ui.card>
        </div>
        <div class="space-y-5">
            <x-ui.card class="space-y-4">
                <x-ui.select name="status" :label="__('Durum')" :value="$course->status?->value" :options="\App\Enums\CourseStatus::options()" />
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input name="price" :label="__('Fiyat (₺)')" :value="$exists ? number_format($course->price / 100, 2, ',', '.') : ''" inputmode="decimal" required />
                    <x-ui.input name="compare_price" :label="__('Eski fiyat (₺)')" :value="$course->compare_price ? number_format($course->compare_price / 100, 2, ',', '.') : ''" inputmode="decimal" />
                </div>
                <x-ui.select name="category_id" :label="__('Kategori')" :value="$course->category_id" :options="$categories" :placeholder="__('Seçin')" />
                @if (auth()->user()->hasRole('yonetici'))<x-ui.select name="instructor_id" :label="__('Eğitmen')" :value="$course->instructor_id" :options="$instructors" :placeholder="__('Seçin')" />@endif
                @if ($isOnline)
                    <x-ui.select name="level" :label="__('Seviye')" :value="$course->level" :options="['baslangic' => __('Başlangıç'), 'orta' => __('Orta'), 'ileri' => __('İleri')]" :placeholder="__('Belirtilmemiş')" />
                    <x-ui.input name="duration_minutes" type="number" :label="__('Toplam süre (dk)')" :value="$course->duration_minutes" />
                @else
                    <input type="hidden" name="is_live_online" value="0"><x-ui.checkbox name="is_live_online" :checked="old('is_live_online', $course->is_live_online)">{{ __('Canlı online eğitim (mekân yerine Zoom vb. bağlantı)') }}</x-ui.checkbox>
                    <x-ui.input name="location" :label="__('Genel mekân (yüz yüze etkinlikte)')" :value="$course->location" />
                @endif
            </x-ui.card>
            <x-ui.card class="space-y-3">
                <h2 class="text-lg">{{ __('Kapak görseli') }}</h2>
                @if ($course->cover_path)<img src="{{ upload_url($course->cover_path) }}" alt="" class="aspect-[16/10] w-full rounded-md object-cover">@endif
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm">
                @error('cover')<p class="text-sm text-danger">{{ $message }}</p>@enderror
            </x-ui.card>
            @if (auth()->user()->hasRole('yonetici'))<x-ui.card class="space-y-3">@include('admin._shares', ['model' => $course])</x-ui.card>@endif
            <x-ui.card class="space-y-3">
                <x-ui.checkbox name="is_featured" :checked="$course->is_featured">{{ __('Ana sayfada öne çıkar') }}</x-ui.checkbox>
                @if ($isOnline && feature('certificates'))<x-ui.checkbox name="certificate_enabled" :checked="$course->certificate_enabled">{{ __('Tamamlama sertifikası ver') }}</x-ui.checkbox>@endif
                @if ($isOnline && feature('membership_page'))<x-ui.checkbox name="in_subscription" :checked="$course->in_subscription">{{ __('Abonelik kapsamında') }}</x-ui.checkbox>@endif
            </x-ui.card>
            <div class="flex gap-3"><x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button>@if ($exists && $course->status === \App\Enums\CourseStatus::Published)<x-ui.button :href="url('/'.($isOnline ? 'egitimler/' : 'etkinlikler/').$course->slug)" variant="secondary" target="_blank">{{ __('Sayfayı gör') }}</x-ui.button>@endif</div>
        </div>
    </form>

    @can('delete', $course)@if ($exists)
        <form method="POST" action="{{ route('admin.'.$base.'.destroy', $course) }}" class="mt-10 max-w-5xl border-t border-line pt-6" onsubmit="return confirm('{{ __('Bu kayıt silinsin mi? Satın alımlar ve erişimler korunur.') }}')">
            @csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button>
        </form>
    @endif @endcan
</x-layouts.admin>
