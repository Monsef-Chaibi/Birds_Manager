<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('Birds Manager') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="min-h-screen bg-[#f3f8f2] text-slate-800 antialiased">
    <main class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6">
        <div aria-hidden="true" class="pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-green-200/60 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-28 -right-20 h-96 w-96 rounded-full bg-emerald-100/80 blur-3xl"></div>
        <div class="relative z-10 w-full max-w-md">
            {{ $slot }}
            <p class="mt-8 text-center text-xs text-slate-500">
                {{ __('Your birds, cared for in one place.') }}
            </p>
        </div>
    </main>
    @livewireScripts
</body>

</html>
