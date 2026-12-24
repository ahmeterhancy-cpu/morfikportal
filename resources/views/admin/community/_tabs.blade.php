{{-- Süzgeç sekmeleri: $tabs [anahtar => etiket], $counts [anahtar => sayı], $param sorgu adı, $current seçili anahtar --}}
<nav class="-mx-1 flex gap-1 overflow-x-auto border-b border-line px-1 [scrollbar-width:none]" aria-label="{{ $label ?? __('Süzgeç') }}">
    @foreach ($tabs as $key => $text)
        <a href="{{ request()->fullUrlWithQuery([$param => $key === '' ? null : $key, 'page' => null]) }}" @if ((string) $current === (string) $key) aria-current="page" @endif
           @class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => (string) $current === (string) $key, 'border-transparent text-muted hover:text-ink' => (string) $current !== (string) $key])>
            {{ $text }}@isset($counts[$key])<span class="rounded-sm bg-paper px-1.5 text-xs tabular-nums text-muted">{{ $counts[$key] }}</span>@endisset
        </a>
    @endforeach
</nav>
