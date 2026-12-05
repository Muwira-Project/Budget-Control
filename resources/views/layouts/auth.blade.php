<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests" />

    <link rel="icon" href="{{ $companyLogoUrl ?? asset('favicon.ico') }}">
    <title>{{ __('Login') }} | {{ $companyName ?? config('app.name', 'MyFinance') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        .animate-float-slow {
            animation: floatSlow 6s ease-in-out infinite;
        }
    </style>
</head>

<body class="font-sans antialiased">
    <div class="flex min-h-screen bg-slate-100">

        {{-- LEFT: 3D Illustration Stage (desktop/tablet) --}}
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-brand-700 md:flex md:w-[44%] lg:w-1/2">
            {{-- Soft 3D ambient glows --}}
            <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-emerald-300/15 blur-3xl"></div>
            <div class="pointer-events-none absolute left-1/2 top-1/2 h-[30rem] w-[30rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-emerald-300/20 blur-3xl"></div>

            {{-- Small subtle 3D logo badge, top-left corner --}}
            <a href="{{ route('login') }}" class="absolute left-7 top-7 z-20 inline-flex items-center gap-2 rounded-2xl bg-white/95 px-3.5 py-2 shadow-[0_10px_24px_-6px_rgba(0,0,0,0.4),inset_0_2px_0_rgba(255,255,255,1)] ring-1 ring-white/30 backdrop-blur-md transition hover:-translate-y-0.5 hover:bg-white" aria-label="ERGE MyFinance">
                <x-application-logo class="h-7 w-auto object-contain" />
            </a>

            {{-- 3D Finance illustration with floating depth --}}
            <div class="relative z-10 flex h-full w-full flex-col items-center justify-center p-8 lg:p-12">
                @if (isset($companyLoginIllustrationUrl) && $companyLoginIllustrationUrl)
                    @php
                        $illustrationFit = $companyIllustrationFit ?? 'cover';
                        $illustrationPosition = $companyIllustrationPosition ?? 'center';
                    @endphp
                    <img src="{{ $companyLoginIllustrationUrl }}" alt="" aria-hidden="true" class="h-full w-full"
                         style="object-fit: {{ $illustrationFit }}; object-position: {{ $illustrationPosition }};" />
                @else
                    <img src="{{ asset('images/login-illustration.png') }}" alt="" aria-hidden="true" class="animate-float-slow max-h-[80vh] w-full max-w-xl object-contain drop-shadow-[0_28px_36px_rgba(2,20,14,0.55)]" />
                    <div class="mt-2 h-5 w-3/5 rounded-full bg-brand-950/50 blur-xl"></div>
                @endif
            </div>
        </div>

        {{-- RIGHT: 3D Tactile Login Form --}}
        <div class="relative flex w-full items-center justify-center overflow-hidden bg-gradient-to-br from-slate-100 via-emerald-50/40 to-slate-100 px-6 py-12 md:w-[56%] lg:w-1/2 lg:px-10">
            {{-- Subtle ambient accents matching left panel --}}
            <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-brand-200/30 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 h-80 w-80 rounded-full bg-emerald-200/25 blur-3xl"></div>

            <div class="relative z-10 w-full max-w-md">
                <div class="mb-7 text-center">
                    <div class="mb-5 inline-flex items-center justify-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-b from-white to-slate-50 p-2 shadow-[0_8px_18px_-4px_rgba(15,23,42,0.14),0_2px_4px_rgba(15,23,42,0.06),inset_0_2px_0_#ffffff] ring-1 ring-slate-200/80">
                            <x-application-logo class="h-7 w-auto object-contain" />
                        </div>
                        <span class="text-xl font-bold tracking-tight text-slate-900">myfinance</span>
                    </div>
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">{{ __('Welcome back') }}</h2>
                    <p class="mt-2 text-sm text-slate-500">{{ __('Sign in to continue to') }} <span class="font-semibold text-slate-700">{{ $companyName ?? 'MyFinance' }}</span></p>
                </div>

                {{-- 3D Soft-Clay Card --}}
                <div class="rounded-3xl border border-white/90 bg-gradient-to-b from-white to-slate-50/90 p-7 shadow-[0_24px_48px_-12px_rgba(5,43,30,0.12),0_10px_20px_-8px_rgba(15,23,42,0.06),inset_0_2px_0_0_rgba(255,255,255,0.95)] ring-1 ring-slate-200/70 sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>

</html>