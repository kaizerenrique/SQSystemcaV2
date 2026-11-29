<div class="pb-24 lg:pb-0">
    <nav class="text-sm text-slate-500" aria-label="Ruta de navegación">
        <a href="{{ url('/') }}" class="hover:text-brand-700">Inicio</a>
        <span class="mx-1.5 text-slate-300" aria-hidden="true">/</span>
        <a href="{{ route('catalogo.index') }}" class="hover:text-brand-700">Catálogo</a>
        <span class="mx-1.5 text-slate-300" aria-hidden="true">/</span>
        <span class="font-medium text-slate-700">{{ $laboratorio->nombre }}</span>
    </nav>

    {{-- Cabecera del laboratorio --}}
    <header class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-card">
        <div class="h-20 bg-gradient-to-r from-brand-600 via-brand-500 to-accent-600"></div>

        <div class="px-5 pb-5 sm:px-6">
            <div class="-mt-8 flex flex-wrap items-end justify-between gap-4">
                <div class="flex items-end gap-4">
                    @php
                        $iniciales = \Illuminate\Support\Str::of($laboratorio->nombre)
                            ->explode(' ')
                            ->filter()
                            ->take(2)
                            ->map(fn ($palabra) => mb_substr($palabra, 0, 1))
                            ->implode('');
                        $ubicacion = collect([
                            $laboratorio->municipio?->municipio,
                            $laboratorio->estado?->estado,
                        ])->filter()->implode(', ');
                    @endphp

                    <span class="flex size-16 shrink-0 items-center justify-center rounded-xl border-4 border-white bg-gradient-to-br from-brand-600 to-accent-600 text-xl font-semibold text-white shadow-sm">
                        {{ $iniciales ?: 'QL' }}
                    </span>

                    <div class="pb-1">
                        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $laboratorio->nombre }}</h1>
                        <p class="text-sm text-slate-500">
                            {{ $ubicacion !== '' ? $ubicacion : 'Ubicación no publicada' }}
                        </p>
                    </div>
                </div>

                <span @class([
                    'mb-1 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium',
                    'bg-success-100 text-success-800' => $apertura['estado'] === 'abierto',
                    'bg-slate-100 text-slate-600' => $apertura['estado'] === 'cerrado',
                    'bg-slate-100 text-slate-500' => $apertura['estado'] === 'sin_horario',
                ])>
                    @if ($apertura['estado'] === 'abierto')
                        <span class="size-1.5 rounded-full bg-success-600" aria-hidden="true"></span>
                    @endif
                    {{ $apertura['etiqueta'] }}
                </span>
            </div>

            <div class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div class="flex items-start gap-2">
                    <svg class="mt-0.5 size-5 shrink-0 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                    </svg>
                    <span class="text-slate-600">{{ $laboratorio->direccion ?: 'Dirección no publicada' }}</span>
                </div>

                <div class="flex items-start gap-2">
                    <svg class="mt-0.5 size-5 shrink-0 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
                    </svg>
                    <span class="text-slate-600">{{ $pruebas->count() }} {{ $pruebas->count() === 1 ? 'prueba disponible' : 'pruebas disponibles' }}</span>
                </div>
            </div>

            {{-- Horario --}}
            <div class="mt-4 border-t border-slate-100 pt-4">
                <h2 class="text-sm font-semibold text-slate-700">Horario de atención</h2>
                <div class="mt-2 flex flex-wrap gap-2">
                    @php($horarios = $laboratorio->horario_atencion ?? [])
                    @if (array_key_exists('lunes_viernes', $horarios))
                        @foreach ([
                            'lunes_viernes' => 'Lunes a viernes',
                            'sabado' => 'Sábado',
                            'domingo' => 'Domingo',
                        ] as $grupo => $etiqueta)
                            @php($horario = $horarios[$grupo] ?? [])
                            @php($activo = filter_var($horario['activo'] ?? false, FILTER_VALIDATE_BOOLEAN))
                            <span @class([
                                'rounded-full px-3 py-1 text-sm',
                                'bg-slate-100 text-slate-700' => $activo,
                                'bg-slate-50 text-slate-400' => ! $activo,
                            ])>
                                {{ $etiqueta }}:
                                @if ($activo)
                                    {{ $horario['desde'] }}–{{ $horario['hasta'] }}
                                @else
                                    Cerrado
                                @endif
                            </span>
                        @endforeach
                    @else
                        @foreach ([
                            'lunes' => 'Lunes',
                            'martes' => 'Martes',
                            'miercoles' => 'Miércoles',
                            'jueves' => 'Jueves',
                            'viernes' => 'Viernes',
                            'sabado' => 'Sábado',
                            'domingo' => 'Domingo',
                        ] as $dia => $etiqueta)
                            @php($horario = $horarios[$dia] ?? [])
                            @php($habilitado = is_array($horario) && ($horario['desde'] ?? '') !== '' && ($horario['hasta'] ?? '') !== '')
                            <span @class([
                                'rounded-full px-3 py-1 text-sm',
                                'bg-slate-100 text-slate-700' => $habilitado,
                                'bg-slate-50 text-slate-400' => ! $habilitado,
                            ])>
                                {{ $etiqueta }}:
                                @if ($habilitado)
                                    {{ $horario['desde'] }}–{{ $horario['hasta'] }}
                                @else
                                    Cerrado
                                @endif
                            </span>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </header>

    @if (session()->has('catalogo_mensaje'))
        <div class="mt-4 flex items-center gap-2 rounded-lg border border-success-200 bg-success-50 p-3 text-sm text-success-800" role="status">
            <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            {{ session('catalogo_mensaje') }}
        </div>
    @endif

    @error('carrito')
        <div class="mt-4 rounded-lg border border-danger-200 bg-danger-50 p-3 text-sm text-danger-700" role="alert">
            {{ $message }}
        </div>
    @enderror

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Pruebas --}}
        <section class="lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Pruebas disponibles</h2>
                <p class="text-sm text-slate-500">{{ $pruebas->count() }} en total</p>
            </div>

            <div class="mt-3 space-y-3">
                @forelse ($pruebas as $prueba)
                    @php($cantidad = (int) ($items[$prueba->id] ?? 0))

                    <article wire:key="prueba-{{ $prueba->id }}"
                        class="rounded-xl border border-slate-200 bg-white p-4 shadow-card transition hover:border-brand-200 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base font-semibold text-slate-900">{{ $prueba->nombre }}</h3>
                                @if ($prueba->descripcion)
                                    <p class="mt-1 text-sm text-slate-600">{{ $prueba->descripcion }}</p>
                                @endif
                                <p class="mt-2 text-lg font-semibold text-slate-900">
                                    ${{ number_format((float) $prueba->precio_usd, 2) }}
                                    <span class="text-sm font-medium text-slate-500">USD</span>
                                </p>
                            </div>

                            @if ($cantidad > 0)
                                <div class="flex items-center gap-1 rounded-lg border border-slate-300 p-1">
                                    <button type="button" wire:click="quitarPrueba({{ $prueba->id }})"
                                        class="flex size-8 items-center justify-center rounded-md text-slate-600 transition hover:bg-slate-100"
                                        aria-label="Quitar una unidad de {{ $prueba->nombre }}">
                                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                                        </svg>
                                    </button>
                                    <span class="w-8 text-center text-sm font-semibold text-slate-900" aria-live="polite">{{ $cantidad }}</span>
                                    <button type="button" wire:click="agregarPrueba({{ $prueba->id }})"
                                        class="flex size-8 items-center justify-center rounded-md text-slate-600 transition hover:bg-slate-100"
                                        aria-label="Agregar una unidad de {{ $prueba->nombre }}">
                                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                        </svg>
                                    </button>
                                </div>
                            @else
                                <button type="button" wire:click="agregarPrueba({{ $prueba->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    Agregar
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center">
                        <p class="text-base font-semibold text-slate-900">Este laboratorio aún no publicó pruebas</p>
                        <p class="mt-1 text-sm text-slate-500">Vuelve pronto o explora otros laboratorios del catálogo.</p>
                        <a href="{{ route('catalogo.index') }}"
                            class="mt-4 inline-flex rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Ver otros laboratorios
                        </a>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Resumen del carrito --}}
        <aside class="lg:col-span-1">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-card lg:sticky lg:top-24">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Tu selección</h2>
                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">
                        {{ $cantidadEnCarrito }} {{ $cantidadEnCarrito === 1 ? 'prueba' : 'pruebas' }}
                    </span>
                </div>

                @if ($pruebasEnCarrito->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">
                        Agrega pruebas para continuar con la reserva.
                    </p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($pruebasEnCarrito as $itemCarrito)
                            @php($cantidadItem = (int) ($items[$itemCarrito->id] ?? 0))
                            <li class="flex items-start justify-between gap-3 py-2.5 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-800">{{ $itemCarrito->nombre }}</p>
                                    <p class="text-xs text-slate-500">× {{ $cantidadItem }}</p>
                                </div>
                                <p class="whitespace-nowrap font-medium text-slate-900">
                                    ${{ number_format((float) $itemCarrito->precio_usd * $cantidadItem, 2) }}
                                </p>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-200 pt-4">
                        <span class="text-sm font-medium text-slate-600">Total</span>
                        <span class="text-xl font-semibold text-slate-900">${{ number_format($totalCarrito, 2) }} <span class="text-sm font-medium text-slate-500">USD</span></span>
                    </div>

                    <a href="{{ route('reservas.checkout') }}"
                        class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Continuar con la reserva
                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>

                    <button type="button" wire:click="vaciarCarrito"
                        class="mt-2 w-full rounded-lg px-4 py-2 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-700">
                        Vaciar carrito
                    </button>
                @endif
            </div>
        </aside>
    </div>

    {{-- Barra fija en móvil --}}
    @if ($cantidadEnCarrito > 0)
        <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs text-slate-500">{{ $cantidadEnCarrito }} {{ $cantidadEnCarrito === 1 ? 'prueba' : 'pruebas' }}</p>
                    <p class="text-lg font-semibold text-slate-900">${{ number_format($totalCarrito, 2) }}</p>
                </div>
                <a href="{{ route('reservas.checkout') }}"
                    class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    Continuar
                </a>
            </div>
        </div>
    @endif
</div>
