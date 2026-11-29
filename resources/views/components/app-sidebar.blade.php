@php
    $user = auth()->user();

    $can = function (string $permission) use ($user) {
        try {
            return (bool) $user?->hasPermissionTo($permission);
        } catch (\Throwable $e) {
            return false;
        }
    };

    $hasRole = function (string $role) use ($user) {
        try {
            return (bool) $user?->hasRole($role);
        } catch (\Throwable $e) {
            return false;
        }
    };

    $icons = [
        'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />',
        'beaker' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />',
        'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />',
        'plus-circle' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'sliders' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />',
        'inbox' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z" />',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />',
        'document' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />',
        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />',
    ];

    $groups = [];

    $groups[] = [
        'title' => null,
        'items' => [
            ['label' => 'Inicio', 'icon' => 'home', 'url' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ['label' => 'Catálogo', 'icon' => 'beaker', 'url' => route('catalogo.index'), 'active' => request()->routeIs('catalogo.*')],
        ],
    ];

    if ($hasRole('Usuario')) {
        $groups[] = [
            'title' => 'Mis servicios',
            'items' => [
                ['label' => 'Mis reservas', 'icon' => 'calendar', 'url' => route('reservas.mias'), 'active' => request()->routeIs('reservas.mias')],
            ],
        ];
    }

    if ($hasRole('Laboratorio')) {
        $groups[] = [
            'title' => 'Mi laboratorio',
            'items' => [
                ['label' => 'Publicar una prueba', 'icon' => 'plus-circle', 'url' => route('laboratorio.catalogo'), 'active' => request()->routeIs('laboratorio.catalogo')],
                ['label' => 'Configuración de catálogo', 'icon' => 'sliders', 'url' => route('laboratorio.configuracion-catalogo'), 'active' => request()->routeIs('laboratorio.configuracion-catalogo')],
                ['label' => 'Reservas recibidas', 'icon' => 'inbox', 'url' => route('laboratorio.reservas'), 'active' => request()->routeIs('laboratorio.reservas')],
            ],
        ];
    }

    $adminItems = [];

    if ($can('menuAdmin')) {
        $adminItems[] = ['label' => 'Usuarios', 'icon' => 'users', 'url' => route('usuarios'), 'active' => request()->routeIs('usuarios')];
    }

    if ($can('documentoslab')) {
        $adminItems[] = ['label' => 'Documentos', 'icon' => 'document', 'url' => route('registro-de-documentos'), 'active' => request()->routeIs('registro-de-documentos')];
    }

    if ($hasRole('Administrador')) {
        $adminItems[] = ['label' => 'Estadísticas', 'icon' => 'chart', 'url' => route('estadisticas'), 'active' => request()->routeIs('estadisticas')];
    }

    if ($adminItems) {
        $groups[] = ['title' => 'Administración', 'items' => $adminItems];
    }
@endphp

<div x-show="sidebarOpen" x-cloak x-transition.opacity.duration.150ms
    x-on:click="sidebarOpen = false"
    class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden" aria-hidden="true"></div>

<aside id="app-sidebar"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out lg:translate-x-0"
    aria-label="Navegación principal">

    <div class="flex h-16 shrink-0 items-center gap-2 border-b border-slate-200 px-4">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <img src="{{ asset('plantilla/logo.png') }}" alt="{{ config('app.name') }}" class="size-9 object-contain">
            <span class="text-base font-semibold text-slate-900">{{ config('app.name', 'Qslab') }}</span>
        </a>

        <button type="button" x-on:click="sidebarOpen = false"
            class="ml-auto rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 lg:hidden"
            aria-label="Cerrar menú">
            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
        @foreach ($groups as $group)
            <div>
                @if ($group['title'])
                    <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">
                        {{ $group['title'] }}
                    </p>
                @endif

                <ul class="space-y-1">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                                    {{ $item['active']
                                        ? 'bg-brand-50 text-brand-700'
                                        : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <svg class="size-5 shrink-0 {{ $item['active'] ? 'text-brand-600' : 'text-slate-400 group-hover:text-slate-500' }}"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                    stroke="currentColor" aria-hidden="true">
                                    {!! $icons[$item['icon']] ?? '' !!}
                                </svg>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-slate-200 p-3">
        <a href="{{ route('profile.show') }}"
            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
            <svg class="size-5 shrink-0 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
            <span class="truncate">Mi perfil</span>
        </a>
    </div>
</aside>
