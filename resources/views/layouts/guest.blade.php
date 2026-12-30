<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a201a">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>{{ $title ?? 'Sign in' }} · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-pine-950 font-sans text-ink antialiased">
    <div class="relative flex min-h-dvh flex-col overflow-hidden">
        <div class="pointer-events-none absolute -top-28 -right-24 h-80 w-80 rounded-full bg-pine-600/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-sun/10 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/3 left-1/2 h-96 w-96 -translate-x-1/2 rounded-full border border-white/5"></div>
        <div class="pointer-events-none absolute top-1/3 left-1/2 h-[28rem] w-[28rem] -translate-x-1/2 -translate-y-12 rounded-full border border-white/5"></div>

        <main class="relative mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-5 pt-12 pb-10">
            <div class="mb-7 flex flex-col items-center text-center">
                <span class="grid h-16 w-16 place-items-center rounded-[1.4rem] bg-paper shadow-2xl shadow-black/30">
                    <x-logo class="h-11 w-11 text-pine-800" />
                </span>
                <h1 class="mt-4 text-2xl font-semibold tracking-tight text-white">ECHS Polyclinic</h1>
                <p class="mt-1 text-[11px] font-semibold tracking-[0.2em] text-pine-200/70 uppercase">Daily Patient Count</p>
            </div>

            <div class="rounded-[2rem] bg-paper p-6 shadow-2xl shadow-black/30 ring-1 ring-white/10 sm:p-7">
                @yield('content')
            </div>

            <p class="mt-6 text-center text-[11px] font-medium tracking-wide text-pine-200/50">One number per day. Counted, submitted, reported.</p>
        </main>
    </div>
</body>
</html>
