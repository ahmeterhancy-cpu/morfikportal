{{-- Favori ekle/çıkar (kalp). Kendi durumunu bilir; istek başına tek sorgu. Kullanım: <x-site.favorite-button :course="$course" /> --}}
@props(['course', 'labelled' => false])
@php($user = auth()->user())
@php($on = app(\App\Services\Community\Favorites::class)->has($user, $course))
@php($addLabel = __('Favorilere ekle: :t', ['t' => $course->title]))
@php($removeLabel = __('Favorilerden çıkar: :t', ['t' => $course->title]))
@php($box = $labelled ? 'h-10 gap-2 px-3 text-sm font-medium' : 'size-10')
@if (! $user)
    <a href="{{ route('login') }}" {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-full border border-line bg-surface text-muted shadow-card hover:text-accent '.$box]) }} aria-label="{{ $addLabel }}" title="{{ __('Favorilere eklemek için giriş yapın') }}">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M12 20s-7-4.4-9.2-8.6C1.2 8.3 3 4.5 6.6 4.5c2.1 0 3.6 1.2 5.4 3.2 1.8-2 3.3-3.2 5.4-3.2 3.6 0 5.4 3.8 3.8 6.9C19 15.6 12 20 12 20z"/></svg>
        @if ($labelled)<span>{{ __('Favorilere ekle') }}</span>@endif
    </a>
@else
    <form method="POST" action="{{ route('panel.favorites.toggle', $course) }}" {{ $attributes->only('class')->merge(['class' => 'inline-flex shrink-0']) }}
          x-data="{ fav: @js($on), busy: false }"
          x-on:submit.prevent="if (busy) return; busy = true; fetch($el.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': $el.querySelector('[name=_token]').value } }).then(r => r.ok && r.headers.get('content-type')?.includes('json') ? r.json() : Promise.reject()).then(d => { fav = d.favorited; }).catch(() => $el.submit()).finally(() => busy = false)">
        @csrf
        <button type="submit" class="inline-flex items-center justify-center rounded-full border border-line bg-surface shadow-card transition-colors hover:text-accent {{ $box }} {{ $on ? 'text-accent' : 'text-muted' }}"
                :class="{ 'text-accent': fav, 'text-muted': !fav }"
                :aria-pressed="fav.toString()" aria-pressed="{{ $on ? 'true' : 'false' }}"
                :aria-label="fav ? @js($removeLabel) : @js($addLabel)" aria-label="{{ $on ? $removeLabel : $addLabel }}">
            <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true" focusable="false" stroke="currentColor" stroke-width="2" stroke-linejoin="round" :fill="fav ? 'currentColor' : 'none'" fill="{{ $on ? 'currentColor' : 'none' }}"><path d="M12 20s-7-4.4-9.2-8.6C1.2 8.3 3 4.5 6.6 4.5c2.1 0 3.6 1.2 5.4 3.2 1.8-2 3.3-3.2 5.4-3.2 3.6 0 5.4 3.8 3.8 6.9C19 15.6 12 20 12 20z"/></svg>
            @if ($labelled)<span x-text="fav ? @js(__('Favorilerde')) : @js(__('Favorilere ekle'))">{{ $on ? __('Favorilerde') : __('Favorilere ekle') }}</span>@endif
        </button>
    </form>
@endif
