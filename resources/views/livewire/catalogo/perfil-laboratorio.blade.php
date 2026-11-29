<div>
    <a href="{{ route('catalogo.index') }}" class="text-sm text-brand-600 hover:underline">← Todos los laboratorios</a>

    <div class="mt-5 rounded-xl bg-white p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-4 sm:flex-row">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">{{ $laboratorio->nombre }}</h1>
                <p class="mt-2 text-slate-600">{{ $laboratorio->direccion ?: 'Dirección no publicada' }}</p>
            </div>
            <div class="self-start rounded-lg bg-brand-50 px-4 py-3 text-sm text-brand-800">
                Carrito: {{ $cantidadEnCarrito }} prueba(s)
            </div>
        </div>

        @if (session()->has('catalogo_mensaje'))
            <p class="mt-4 rounded-lg bg-success-50 p-3 text-sm text-success-800">{{ session('catalogo_mensaje') }}</p>
        @endif
        @error('carrito')
            <p class="mt-4 rounded-lg bg-danger-50 p-3 text-sm text-danger-700">{{ $message }}</p>
        @enderror

        <div class="mt-6">
            <h2 class="text-lg font-semibold text-slate-900">Horario de atención</h2>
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
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-700">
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
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-700">
                            {{ $etiqueta }}:
                            @if (is_array($horario) && ($horario['desde'] ?? '') !== '' && ($horario['hasta'] ?? '') !== '')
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

    <div class="mt-6 space-y-4">
        <h2 class="text-2xl font-bold text-slate-900">Pruebas disponibles</h2>
        @forelse ($pruebas as $prueba)
            <article class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">{{ $prueba->nombre }}</h3>
                    @if ($prueba->descripcion)
                        <p class="mt-1 text-sm text-slate-600">{{ $prueba->descripcion }}</p>
                    @endif
                    <p class="mt-2 font-semibold text-slate-800">${{ number_format((float) $prueba->precio_usd, 2) }} USD</p>
                </div>
                <button type="button" wire:click="agregarPrueba({{ $prueba->id }})"
                    class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white hover:bg-brand-700">
                    Agregar
                </button>
            </article>
        @empty
            <p class="rounded-lg bg-white p-6 text-slate-600">No hay pruebas publicadas.</p>
        @endforelse
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('reservas.checkout') }}"
            class="rounded-lg bg-success-700 px-5 py-3 font-semibold text-white hover:bg-success-800">
            Continuar con la reserva
        </a>
        @if ($cantidadEnCarrito > 0)
            <button type="button" wire:click="vaciarCarrito" class="rounded-lg border border-slate-300 px-5 py-3 text-slate-700">
                Vaciar carrito
            </button>
        @endif
    </div>
</div>
