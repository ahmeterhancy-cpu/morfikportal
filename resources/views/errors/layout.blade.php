<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen grid place-items-center px-6">
    <main class="max-w-md text-center">
        <p class="font-serif text-6xl text-brand">@yield('code')</p>
        <h1 class="mt-4 text-2xl">@yield('heading')</h1>
        <p class="mt-3 text-muted">@yield('message')</p>
        <div class="mt-8">
            <a href="{{ url('/') }}" class="inline-flex h-11 items-center rounded-md bg-brand px-5 text-white hover:bg-brand-700">{{ __('Ana sayfaya dön') }}</a>
        </div>
    </main>
</body>
</html>
