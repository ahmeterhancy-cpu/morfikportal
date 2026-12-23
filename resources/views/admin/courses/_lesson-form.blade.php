@php($sections = $sections ?? [])
@php($dt = fn ($v) => $v?->format('Y-m-d\TH:i'))
<form method="POST" action="{{ $action }}" class="space-y-3" x-data="{ type: @js($lesson?->type?->value ?? 'video') }">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <x-ui.input name="title" :label="__('Ders adı')" :value="$lesson?->title" required />
    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.select name="type" :label="__('Tür')" :value="$lesson?->type?->value ?? 'video'" :options="\App\Enums\LessonType::options()" x-model="type" />
        <x-ui.input name="duration" :label="__('Süre')" :value="$lesson?->durationLabel()" placeholder="12:30" :hint="__('dk, dk:sn veya sa:dk:sn')" inputmode="numeric" />
        @if ($sections)
            <x-ui.select name="section_id" :label="__('Bölüm')" :value="$lesson?->section_id" :options="$sections" />
        @endif
    </div>
    <div class="grid gap-3 sm:grid-cols-2" x-show="type === 'video'">
        <x-ui.select name="video_provider" :label="__('Video sağlayıcı')" :value="$lesson?->video_provider?->value" :options="\App\Enums\VideoProviderType::options()" :placeholder="__('Varsayılan')" />
        <x-ui.input name="video_ref" :label="__('Video kimliği')" :value="$lesson?->video_ref" :hint="__('Bunny: GUID · Vimeo: sayı · YouTube: 11 karakter')" />
    </div>
    <div class="grid gap-3 sm:grid-cols-2" x-show="type === 'live'" x-cloak>
        <x-ui.input name="live_starts_at" type="datetime-local" :label="__('Canlı ders zamanı')" :value="$dt($lesson?->live_starts_at)" />
        <x-ui.input name="live_url" type="url" :label="__('Katılım bağlantısı')" :value="$lesson?->live_url" placeholder="https://" />
    </div>
    <div class="grid gap-3 sm:grid-cols-2">
        <x-ui.input name="drip_days" type="number" min="0" max="3650" :label="__('Kayıttan kaç gün sonra açılsın')" :value="$lesson?->drip_days" :placeholder="__('Hemen')" />
        <x-ui.input name="available_at" type="datetime-local" :label="__('Açılış tarihi')" :value="$dt($lesson?->available_at)" />
    </div>
    <div>
        <x-ui.label>
            <span x-show="type !== 'assignment'">{{ __('İçerik') }}</span>
            <span x-show="type === 'assignment'" x-cloak>{{ __('Ödev yönergesi') }}</span>
        </x-ui.label>
        <x-ui.textarea name="content" rows="4" aria-label="{{ __('İçerik') }}">{{ $lesson?->content }}</x-ui.textarea>
    </div>
    <x-ui.checkbox name="is_preview" :checked="$lesson?->is_preview ?? false">{{ __('Herkese açık önizleme dersi') }}</x-ui.checkbox>
    <x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Dersi ekle') : __('Kaydet') }}</x-ui.button>
</form>
