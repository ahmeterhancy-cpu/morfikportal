@props(['title' => null, 'heading' => null, 'subheading' => null])
<x-layouts.base :title="$title" :noindex="true">
    <div class="flex flex-1 flex-col items-center justify-center px-4 py-10">
        <a href="{{ url('/') }}" class="mb-8" aria-label="{{ setting('site.name') }}"><x-ui.logo size="lg" /></a>
        <main id="icerik" class="w-full max-w-md rounded-lg border border-line bg-surface p-6 shadow-card sm:p-8">
            @if ($heading)<h1 class="text-2xl">{{ $heading }}</h1>@endif
            @if ($subheading)<p class="mt-2 text-sm text-muted">{{ $subheading }}</p>@endif
            <div class="@if($heading) mt-6 @endif">{{ $slot }}</div>
        </main>
        <p class="mt-6 text-xs text-muted"><a href="{{ url('/') }}" class="hover:text-ink">← {{ __('Siteye dön') }}</a></p>
    </div>
</x-layouts.base>
