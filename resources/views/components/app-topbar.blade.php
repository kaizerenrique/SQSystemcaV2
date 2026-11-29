@php
    $user = auth()->user();

    $roleName = null;
    $isAdmin = false;

    try {
        $roleName = $user?->getRoleNames()->first();
        $isAdmin = (bool) $user?->hasRole('Administrador');
    } catch (\Throwable $e) {
        $roleName = null;
        $isAdmin = false;
    }
@endphp

<header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
    <button type="button" x-on:click="sidebarOpen = true"
        class="-ml-1 rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 lg:hidden"
        aria-label="Abrir menú" aria-controls="app-sidebar">
        <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
        </svg>
    </button>

    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 lg:hidden">
        <img src="{{ asset('plantilla/logo.png') }}" alt="{{ config('app.name') }}" class="size-8 object-contain">
    </a>

    <div class="ml-auto flex items-center gap-1.5">
        <a href="{{ route('catalogo.index') }}"
            class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 sm:block">
            Catálogo
        </a>

        <div class="relative">
            <x-dropdown align="right" width="60">
                <x-slot name="trigger">
                    <button type="button"
                        class="flex items-center gap-2 rounded-lg p-1.5 transition hover:bg-slate-100 focus:outline-none"
                        aria-label="Menú de cuenta">
                        @if (\Laravel\Jetstream\Jetstream::managesProfilePhotos())
                            <img class="size-8 rounded-full object-cover ring-1 ring-slate-200"
                                src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}">
                        @else
                            <span class="flex size-8 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 ring-1 ring-brand-100">
                                {{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}
                            </span>
                        @endif

                        <span class="hidden text-left sm:block">
                            <span class="block max-w-[10rem] truncate text-sm font-medium leading-tight text-slate-900">{{ $user->name }}</span>
                            @if ($roleName)
                                <span class="block text-xs leading-tight text-slate-500">{{ $roleName }}</span>
                            @endif
                        </span>

                        <svg class="size-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>
                </x-slot>

                <x-slot name="content">
                    <div class="border-b border-slate-100 px-4 py-3">
                        <p class="truncate text-sm font-medium text-slate-900">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                    </div>

                    <x-dropdown-link href="{{ route('profile.show') }}">
                        Mi perfil
                    </x-dropdown-link>

                    @if ($isAdmin && \Laravel\Jetstream\Jetstream::hasApiFeatures())
                        <x-dropdown-link href="{{ route('api-tokens.index') }}">
                            Tokens de API
                        </x-dropdown-link>
                    @endif

                    <x-dropdown-link href="{{ route('catalogo.index') }}">
                        Catálogo
                    </x-dropdown-link>

                    <div class="border-t border-slate-100"></div>

                    <form method="POST" action="{{ route('logout') }}" x-data>
                        @csrf

                        <x-dropdown-link href="{{ route('logout') }}" x-on:click.prevent="$root.submit();">
                            Cerrar sesión
                        </x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>
</header>
