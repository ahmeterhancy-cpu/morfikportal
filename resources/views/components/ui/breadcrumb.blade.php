@props(['items' => []])
<nav aria-label="{{ __('Sayfa yolu') }}" class="text-sm text-muted">
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
        <li><a href="{{ url('/') }}" class="hover:text-ink">{{ __('Ana sayfa') }}</a></li>
        @foreach ($items as $label => $href)
            <li aria-hidden="true">/</li>
            <li>@if ($href)<a href="{{ $href }}" class="hover:text-ink">{{ $label }}</a>@else<span class="text-ink" aria-current="page">{{ $label }}</span>@endif</li>
        @endforeach
    </ol>
</nav>
