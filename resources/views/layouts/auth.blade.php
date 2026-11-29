<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <title>{{ $attributes->get('title') ? $attributes->get('title').' · '.config('app.name', 'Qslab Sistemas') : config('app.name', 'Qslab Sistemas') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-2">
            {{-- Panel de marca --}}
            <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-accent-700 p-10 text-white lg:flex lg:flex-col lg:justify-between">
                <div class="absolute -right-24 -top-24 size-72 rounded-full bg-white/10" aria-hidden="true"></div>
                <div class="absolute -bottom-32 -left-16 size-80 rounded-full bg-white/10" aria-hidden="true"></div>

                <a href="{{ url('/') }}" class="relative flex items-center gap-3">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                        <img src="{{ asset('plantilla/logo.png') }}" alt="{{ config('app.name') }}" class="size-8 object-contain">
                    </span>
                    <span class="text-lg font-semibold">{{ config('app.name', 'Qslab Sistemas') }}</span>
                </a>

                <div class="relative max-w-sm">
                    <p class="text-3xl font-semibold leading-tight tracking-tight">
                        Resultados de laboratorio claros, seguros y disponibles cuando los necesitas.
                    </p>
                    <ul class="mt-8 space-y-4 text-sm text-white/90">
                        <li class="flex items-start gap-3">
                            <svg class="mt-0.5 size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Consulta y descarga tus informes en línea.
                        </li>
                        <li class="flex items-start gap-3">
                            <svg class="mt-0.5 size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Reserva pruebas con laboratorios verificados.
                        </li>
                        <li class="flex items-start gap-3">
                            <svg class="mt-0.5 size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Información protegida y bajo tu control.
                        </li>
                    </ul>
                </div>

                <p class="relative text-xs text-white/70">
                    © {{ now()->year }} {{ config('app.name', 'Qslab Sistemas') }}. Todos los derechos reservados.
                </p>
            </aside>

            {{-- Formulario --}}
            <main class="flex min-h-screen flex-col justify-center px-5 py-10 sm:px-8">
                <div class="mx-auto w-full max-w-md">
                    <a href="{{ url('/') }}" class="mb-8 inline-flex items-center gap-2 lg:hidden">
                        <img src="{{ asset('plantilla/logo.png') }}" alt="{{ config('app.name') }}" class="size-9 object-contain">
                        <span class="text-base font-semibold text-slate-900">{{ config('app.name', 'Qslab Sistemas') }}</span>
                    </a>

                    {{ $slot }}
                </div>
            </main>
        </div>

        @livewireScripts
    </body>
</html>
