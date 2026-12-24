@props(['title' => null, 'description' => null, 'noindex' => false, 'image' => null])
<!DOCTYPE html>
<html lang="tr" class="scroll-pt-20">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ setting('site.name', config('app.name')) }}</title>
    @php($metaDescription = $description ?: (setting('site.meta_description') ?: setting('site.tagline')))
    @if ($metaDescription)<meta name="description" content="{{ $metaDescription }}">@endif
    @if ($noindex || ! app()->isProduction())<meta name="robots" content="noindex, nofollow">@endif
    <meta name="theme-color" content="#7027b5">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ setting('site.name', config('app.name')) }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:title" content="{{ $title ?? setting('site.name', config('app.name')) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($metaDescription)<meta property="og:description" content="{{ $metaDescription }}">@endif
    <meta property="og:image" content="{{ $image ?: asset('img/logo-full.png') }}">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @if (consent('analytics') && setting('analytics.ga4_id'))<script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('analytics.ga4_id') }}"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','{{ setting('analytics.ga4_id') }}');</script>@endif
    {{ $head ?? '' }}
</head>
<body {{ $attributes->merge(['class' => 'min-h-screen flex flex-col']) }}>
    <a href="#icerik" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-md focus:bg-brand focus:px-4 focus:py-2 focus:text-white">{{ __('İçeriğe geç') }}</a>
    {{ $slot }}
    @livewireScripts
    @stack('scripts')
</body>
</html>
