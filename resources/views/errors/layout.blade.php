{{--
    Общий шаблон страниц ошибок. Держим его максимально независимым: никаких Livewire,
    обращений к БД и сессии сверх auth()->check(), чтобы страница 500 сама не упала.
    Стили подключаются только если фронтенд собран.
--}}
@php
    $isLoggedIn = rescue(fn () => auth()->check(), false, false);
    $hasBuild = is_file(public_path('build/manifest.json')) || is_file(public_path('hot'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') · @yield('title') — {{ config('app.name', 'ProfBilimUP') }}</title>
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/favicon-192.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=golos-text:400,500,600,700&display=swap" rel="stylesheet" />
    @if ($hasBuild)
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="font-sans antialiased bg-gray-50 text-gray-900 min-h-screen flex items-center justify-center">
    <main class="max-w-md w-full mx-4 my-10 bg-white rounded-xl border border-gray-100 shadow-card p-8">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 mb-8">
            <img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-9 w-9">
            <span class="text-lg font-bold text-gray-900">{{ config('app.name', 'ProfBilimUP') }}</span>
        </a>

        <p class="text-5xl font-extrabold tracking-tight text-blue-700">@yield('code')</p>
        <h1 class="mt-3 text-xl font-bold text-gray-900">@yield('title')</h1>
        <p class="mt-2 text-sm leading-6 text-gray-600">@yield('message')</p>

        @hasSection('no_actions')
        @else
        <div class="mt-8 flex flex-wrap gap-3">
            @hasSection('actions')
                @yield('actions')
            @else
                @if ($isLoggedIn)
                    <a href="{{ url('/dashboard') }}" class="inline-flex items-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">{{ __('В личный кабинет') }}</a>
                @else
                    <a href="{{ url('/login') }}" class="inline-flex items-center rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">{{ __('Войти') }}</a>
                @endif
                <a href="{{ url('/') }}" class="inline-flex items-center rounded-lg border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">{{ __('На главную') }}</a>
            @endif
        </div>
        @endif
    </main>
</body>
</html>
