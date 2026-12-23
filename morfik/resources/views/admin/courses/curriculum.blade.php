<x-layouts.admin :title="$course->title">
    @include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'mufredat'])
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="max-w-4xl space-y-6">
        @foreach ($course->sections as $section)
            <x-ui.card class="space-y-4" padding="p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.curriculum.section.update', [$course, $section]) }}" class="flex flex-1 gap-2">@csrf @method('PUT')<div class="flex-1"><x-ui.input name="title" :value="$section->title" aria-label="{{ __('Bölüm adı') }}" /></div><x-ui.button type="submit" size="sm" variant="secondary" class="self-center">{{ __('Kaydet') }}</x-ui.button></form>
                    @foreach (['yukari' => '↑', 'asagi' => '↓'] as $dir => $icon)<form method="POST" action="{{ route('admin.curriculum.section.move', [$course, $section]) }}">@csrf<input type="hidden" name="yon" value="{{ $dir }}"><button class="grid size-9 place-items-center rounded-md border border-line hover:bg-line/50" aria-label="{{ $dir }}">{{ $icon }}</button></form>@endforeach
                    <form method="POST" action="{{ route('admin.curriculum.section.destroy', [$course, $section]) }}" onsubmit="return confirm('{{ __('Bölüm ve dersleri silinsin mi?') }}')">@csrf @method('DELETE')<button class="px-2 text-sm text-danger">{{ __('Sil') }}</button></form>
                </div>

                @foreach ($section->lessons as $lesson)
                    <details class="rounded-md border border-line">
                        <summary class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2.5 text-sm"><span>{{ $lesson->title }} <x-ui.badge class="ml-1">{{ $lesson->type->label() }}</x-ui.badge>@if ($lesson->is_preview)<x-ui.badge tone="brand" class="ml-1">{{ __('Önizleme') }}</x-ui.badge>@endif</span></summary>
                        <div class="space-y-3 border-t border-line p-3">
                            @include('admin.courses._lesson-form', ['action' => route('admin.curriculum.lesson.update', [$course, $lesson]), 'method' => 'PUT', 'lesson' => $lesson])
                            <div class="flex flex-wrap gap-2">
                                @foreach (['yukari' => '↑', 'asagi' => '↓'] as $dir => $icon)<form method="POST" action="{{ route('admin.curriculum.lesson.move', [$course, $lesson]) }}">@csrf<input type="hidden" name="yon" value="{{ $dir }}"><button class="grid size-9 place-items-center rounded-md border border-line hover:bg-line/50">{{ $icon }}</button></form>@endforeach
                                <form method="POST" action="{{ route('admin.curriculum.lesson.destroy', [$course, $lesson]) }}" onsubmit="return confirm('{{ __('Ders silinsin mi?') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Dersi sil') }}</x-ui.button></form>
                            </div>
                            <div class="border-t border-line pt-3">
                                <p class="text-sm font-medium">{{ __('Ek dosyalar') }}</p>
                                <ul class="mt-2 space-y-1 text-sm">@foreach ($lesson->attachments as $a)<li class="flex items-center justify-between gap-3"><a class="text-brand underline" href="{{ route('admin.attachment.download', $a) }}">{{ $a->title }}</a><form method="POST" action="{{ route('admin.curriculum.attachment.destroy', [$course, $a]) }}">@csrf @method('DELETE')<button class="text-danger">{{ __('Kaldır') }}</button></form></li>@endforeach</ul>
                                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.curriculum.attachment.store', [$course, $lesson]) }}" class="mt-2 flex flex-wrap items-center gap-2">@csrf<input type="file" name="file" required class="text-sm"><x-ui.button type="submit" size="sm" variant="secondary">{{ __('Yükle') }}</x-ui.button></form>
                            </div>
                        </div>
                    </details>
                @endforeach

                <details class="rounded-md border border-dashed border-line-strong">
                    <summary class="cursor-pointer px-3 py-2.5 text-sm font-medium text-brand">+ {{ __('Ders ekle') }}</summary>
                    <div class="border-t border-line p-3">@include('admin.courses._lesson-form', ['action' => route('admin.curriculum.lesson.store', [$course, $section]), 'method' => 'POST', 'lesson' => null])</div>
                </details>
            </x-ui.card>
        @endforeach

        <x-ui.card padding="p-4"><form method="POST" action="{{ route('admin.curriculum.section.store', $course) }}" class="flex gap-2">@csrf<div class="flex-1"><x-ui.input name="title" :placeholder="__('Yeni bölüm adı')" aria-label="{{ __('Yeni bölüm adı') }}" required /></div><x-ui.button type="submit" class="self-center">{{ __('Bölüm ekle') }}</x-ui.button></form></x-ui.card>
    </div>
</x-layouts.admin>
