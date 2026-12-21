<form method="POST" action="{{ $action }}" class="space-y-3">
    @csrf @if ($method !== 'POST') @method($method) @endif
    <x-ui.input name="title" :label="__('Ders adı')" :value="$lesson?->title" required />
    <div class="grid gap-3 sm:grid-cols-3">
        <x-ui.select name="type" :label="__('Tür')" :value="$lesson?->type?->value ?? 'video'" :options="\App\Enums\LessonType::options()" />
        <x-ui.select name="video_provider" :label="__('Video sağlayıcı')" :value="$lesson?->video_provider" :options="\App\Enums\VideoProviderType::options()" :placeholder="__('Varsayılan')" />
        <x-ui.input name="video_ref" :label="__('Video kimliği')" :value="$lesson?->video_ref" :hint="__('Bunny: video GUID · Vimeo: sayı · YouTube: 11 karakter')" />
    </div>
    <x-ui.input name="duration_minutes" type="number" :label="__('Süre (dk)')" :value="$lesson ? intdiv($lesson->duration_seconds, 60) : ''" />
    <x-ui.textarea name="content" :label="__('İçerik (metin dersleri için)')" rows="4">{{ $lesson?->content }}</x-ui.textarea>
    <x-ui.checkbox name="is_preview" :checked="$lesson?->is_preview ?? false">{{ __('Herkese açık önizleme dersi') }}</x-ui.checkbox>
    <x-ui.button type="submit" size="sm">{{ $method === 'POST' ? __('Dersi ekle') : __('Kaydet') }}</x-ui.button>
</form>
