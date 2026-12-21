@props(['title' => null, 'description' => null, 'noindex' => false])
<!DOCTYPE html>
<html lang="tr" class="scroll-pt-20">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ setting('site.name', config('app.name')) }}</title>
    @if ($description)<meta name="description" content="{{ $description }}">@endif
    @if ($noindex || ! app()->isProduction())<meta name="robots" content="noindex, nofollow">@endif
    <meta name="theme-color" content="#1f4d43">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>
<body {{ $attributes->merge(['class' => 'min-h-screen flex flex-col']) }}>
    <a href="#icerik" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-md focus:bg-brand focus:px-4 focus:py-2 focus:text-white">{{ __('İçeriğe geç') }}</a>
    {{ $slot }}
    @livewireScripts
    @stack('scripts')
</body>
</html>
