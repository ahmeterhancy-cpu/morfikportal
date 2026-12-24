{{-- Kurs/etkinlik satır işlemleri: Görüntüle, Kopyala, Çöpe at / Geri yükle, Kalıcı sil --}}
@php($user = auth()->user())
@php($link = 'text-xs font-medium text-muted hover:text-brand hover:underline')
<div @class(['flex flex-wrap items-center gap-x-4 gap-y-1', 'mt-3 border-t border-line pt-2' => $compact, 'mt-1' => ! $compact])>
    @if ($isTrash)
        @can('delete', $course)
            <form method="POST" action="{{ route('admin.'.$base.'.restore', $course->id) }}">@csrf<button type="submit" class="{{ $link }}">{{ __('Geri yükle') }}</button></form>
            <form method="POST" action="{{ route('admin.'.$base.'.force-destroy', $course->id) }}" onsubmit="return confirm(@js(__('Kalıcı olarak silinsin mi? Bu işlem geri alınamaz.')))">@csrf @method('DELETE')<button type="submit" class="text-xs font-medium text-danger hover:underline">{{ __('Kalıcı sil') }}</button></form>
        @endcan
    @else
        @can('update', $course)<a href="{{ $course->builderUrl() }}" class="{{ $link }}">{{ __('Düzenle') }}</a>@endcan
        @if ($course->isPubliclyVisible())
            <a href="{{ $course->publicUrl() }}" target="_blank" rel="noopener" class="{{ $link }}">{{ __('Görüntüle') }}</a>
        @elseif ($user->can('preview', $course))
            <a href="{{ $course->publicUrl() }}" target="_blank" rel="noopener" class="{{ $link }}">{{ __('Önizle') }}</a>
        @endif
        @if ($canCreate && $user->can('update', $course))
            <form method="POST" action="{{ route('admin.'.$base.'.duplicate', $course) }}">@csrf<button type="submit" class="{{ $link }}">{{ __('Kopyala') }}</button></form>
        @endif
        @can('delete', $course)
            <form method="POST" action="{{ route('admin.'.$base.'.destroy', $course) }}" onsubmit="return confirm(@js(__('Çöpe taşınsın mı? Çöp sekmesinden geri yüklenebilir.')))">@csrf @method('DELETE')<button type="submit" class="text-xs font-medium text-muted hover:text-danger hover:underline">{{ __('Çöpe at') }}</button></form>
        @endcan
    @endif
</div>
