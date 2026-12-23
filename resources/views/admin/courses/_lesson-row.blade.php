{{-- Müfredat ders satırı: sürükleme tutamacı, hızlı düzenleme, ayrıntılı form ve ekler. --}}
@php($static = $static ?? false)
<li @unless ($static) data-drag="lesson" data-id="{{ $lesson->id }}" @endunless class="rounded-md border border-line bg-surface"
    x-data="morfikLessonRow(@js(['url' => route('admin.curriculum.lesson.quick', [$course, $lesson]), 'token' => csrf_token(), 'failed' => __('Kaydedilemedi.'), 'values' => ['title' => $lesson->title, 'duration' => $lesson->durationLabel() ?? '', 'preview' => $lesson->is_preview]]))">
    <div class="flex items-center gap-2 px-2 py-2 sm:px-3">
        @unless ($static)<span class="hidden cursor-grab text-muted sm:inline" title="{{ __('Sürükleyerek sırala') }}" x-on:mousedown="grab($el)" x-on:mouseup="release($el)">{!! $grip !!}</span>@endunless

        <div class="min-w-0 flex-1" x-show="!edit">
            <button type="button" class="flex w-full min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-left text-sm" x-on:click="open = !open" :aria-expanded="open">
                <span class="min-w-0 truncate font-medium" x-text="title">{{ $lesson->title }}</span>
                <x-ui.badge>{{ $lesson->type?->label() }}</x-ui.badge>
                <span class="text-xs text-muted" x-show="duration" x-text="duration">{{ $lesson->durationLabel() }}</span>
                <x-ui.badge tone="brand" x-show="preview">{{ __('Önizleme') }}</x-ui.badge>
                @if ($lesson->drip_days)<x-ui.badge tone="warning">{{ __(':n. gün', ['n' => $lesson->drip_days]) }}</x-ui.badge>@endif
                @if ($lesson->available_at)<x-ui.badge tone="warning">{{ $lesson->available_at->format('d.m.Y') }}</x-ui.badge>@endif
                @if ($lesson->live_starts_at)<x-ui.badge tone="accent">{{ $lesson->live_starts_at->format('d.m.Y H:i') }}</x-ui.badge>@endif
                @if ($lesson->attachments->isNotEmpty())<span class="text-xs text-muted">{{ __(':n dosya', ['n' => $lesson->attachments->count()]) }}</span>@endif
            </button>
        </div>

        <form class="flex min-w-0 flex-1 flex-wrap items-center gap-2" x-show="edit" x-cloak x-on:submit.prevent="quick()">
            <input type="text" x-model="title" required maxlength="200" aria-label="{{ __('Ders adı') }}" class="h-9 min-w-0 flex-1 rounded-md border border-line-strong bg-surface px-2.5 text-sm focus:border-brand focus:outline-none">
            <input type="text" x-model="duration" placeholder="12:30" aria-label="{{ __('Süre') }}" class="h-9 w-20 rounded-md border border-line-strong bg-surface px-2.5 text-sm focus:border-brand focus:outline-none">
            <label class="flex items-center gap-1.5 text-xs"><input type="checkbox" x-model="preview" class="size-4 rounded border-line-strong text-brand">{{ __('Önizleme') }}</label>
            <x-ui.button type="submit" size="sm" x-bind:disabled="busy">{{ __('Kaydet') }}</x-ui.button>
            <button type="button" class="text-xs text-muted" x-on:click="edit = false">{{ __('Vazgeç') }}</button>
            <p class="w-full text-xs text-danger" x-show="error" x-text="error"></p>
        </form>

        <div class="flex shrink-0 items-center gap-1" x-show="!edit">
            <button type="button" class="grid size-8 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink" x-on:click="edit = true; open = false" aria-label="{{ __('Hızlı düzenle') }}" title="{{ __('Hızlı düzenle') }}"><svg class="size-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M10.5 2.5l3 3L5 14H2v-3z"/></svg></button>
            @unless ($static)
                <button type="button" class="grid size-8 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink" x-on:click="nudge($el, -1)" aria-label="{{ __('Dersi yukarı taşı') }}">↑</button>
                <button type="button" class="grid size-8 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink" x-on:click="nudge($el, 1)" aria-label="{{ __('Dersi aşağı taşı') }}">↓</button>
            @endunless
        </div>
    </div>

    <div class="space-y-3 border-t border-line p-3" x-show="open" x-cloak>
        @include('admin.courses._lesson-form', ['action' => route('admin.curriculum.lesson.update', [$course, $lesson]), 'method' => 'PUT', 'lesson' => $lesson, 'sections' => $sectionOptions])
        <form method="POST" action="{{ route('admin.curriculum.lesson.destroy', [$course, $lesson]) }}" onsubmit="return confirm('{{ __('Ders silinsin mi?') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Dersi sil') }}</x-ui.button></form>
        <div class="border-t border-line pt-3">
            <p class="text-sm font-medium">{{ __('Ek dosyalar') }}</p>
            <ul class="mt-2 space-y-1 text-sm">@foreach ($lesson->attachments as $a)<li class="flex items-center justify-between gap-3"><a class="min-w-0 truncate text-brand underline" href="{{ route('admin.attachment.download', $a) }}">{{ $a->title }}</a><form method="POST" action="{{ route('admin.curriculum.attachment.destroy', [$course, $a]) }}">@csrf @method('DELETE')<button class="text-danger">{{ __('Kaldır') }}</button></form></li>@endforeach</ul>
            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.curriculum.attachment.store', [$course, $lesson]) }}" class="mt-2 flex flex-wrap items-center gap-2">@csrf<input type="file" name="file" required class="min-w-0 max-w-full text-sm"><input type="text" name="title" placeholder="{{ __('Başlık (isteğe bağlı)') }}" aria-label="{{ __('Dosya başlığı') }}" class="h-9 min-w-0 flex-1 rounded-md border border-line-strong bg-surface px-2.5 text-sm"><x-ui.button type="submit" size="sm" variant="secondary">{{ __('Yükle') }}</x-ui.button></form>
        </div>
    </div>
</li>
