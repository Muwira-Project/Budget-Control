<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests" />

        <link rel="icon" href="{{ $companyLogoUrl ?? asset('favicon.ico') }}">
        <title>{{ $companyName ?? config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="flex min-h-screen flex-col items-center bg-gradient-to-br from-slate-100 via-emerald-50/40 to-slate-100 px-4 pt-6 sm:justify-center sm:pt-0">
            <div>
                <a href="/" wire:navigate class="inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-b from-white to-slate-50 p-3 shadow-[0_10px_24px_-6px_rgba(15,23,42,0.14),0_2px_4px_rgba(15,23,42,0.06),inset_0_2px_0_#ffffff] ring-1 ring-slate-200/80">
                    <x-application-logo class="h-10 w-10 fill-current text-brand-600" />
                </a>
            </div>

            <div class="mt-6 w-full overflow-hidden rounded-3xl border border-white/90 bg-gradient-to-b from-white to-slate-50/90 px-6 py-6 shadow-[0_24px_48px_-12px_rgba(5,43,30,0.12),0_10px_20px_-8px_rgba(15,23,42,0.06),inset_0_2px_0_0_rgba(255,255,255,0.95)] ring-1 ring-slate-200/70 sm:max-w-md sm:px-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
