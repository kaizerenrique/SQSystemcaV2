<div class="space-y-6">
    @if (session()->has('message'))
        <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('message') }}</div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Dirección y horario</h3>
        <form wire:submit.prevent="guardarUbicacion" class="mt-4 space-y-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="estadoId" class="block text-sm font-medium">Estado</label>
                    <select id="estadoId" wire:model.live="estadoId" class="mt-1 w-full rounded-md border-slate-300">
                        <option value="">Selecciona un estado</option>
                        @foreach ($estados as $estado)
                            <option value="{{ $estado->id }}">{{ $estado->estado }}</option>
                        @endforeach
                    </select>
                    @error('estadoId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="municipioId" class="block text-sm font-medium">Municipio</label>
                    <select id="municipioId" wire:model.live="municipioId" @disabled($estadoId === '')
                        class="mt-1 w-full rounded-md border-slate-300 disabled:bg-slate-100">
                        <option value="">Selecciona un municipio</option>
                        @foreach ($municipios as $municipio)
                            <option value="{{ $municipio->id }}">{{ $municipio->municipio }}</option>
                        @endforeach
                    </select>
                    @error('municipioId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="parroquiaId" class="block text-sm font-medium">Parroquia</label>
                    <select id="parroquiaId" wire:model="parroquiaId" @disabled($municipioId === '')
                        class="mt-1 w-full rounded-md border-slate-300 disabled:bg-slate-100">
                        <option value="">Selecciona una parroquia</option>
                        @foreach ($parroquias as $parroquia)
                            <option value="{{ $parroquia->id }}">{{ $parroquia->parroquia }}</option>
                        @endforeach
                    </select>
                    @error('parroquiaId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ciudadId" class="block text-sm font-medium">Ciudad (opcional)</label>
                    <select id="ciudadId" wire:model="ciudadId" @disabled($estadoId === '')
                        class="mt-1 w-full rounded-md border-slate-300 disabled:bg-slate-100">
                        <option value="">Sin ciudad</option>
                        @foreach ($ciudades as $ciudad)
                            <option value="{{ $ciudad->id }}">{{ $ciudad->ciudad }}</option>
                        @endforeach
                    </select>
                    @error('ciudadId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-xs text-slate-500">El catálogo disponible asocia ciudades solo con el estado.</p>
                </div>
            </div>
            <div>
                <label for="direccion" class="block text-sm font-medium">Dirección detallada (calle, referencia y otros datos)</label>
                <textarea id="direccion" wire:model="direccion" rows="2" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                @error('direccion') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label for="latitud" class="block text-sm font-medium">Latitud (opcional)</label>
                    <input id="latitud" type="number" step="0.0000001" min="-90" max="90" wire:model="latitud"
                        class="mt-1 w-full rounded-md border-slate-300">
                    @error('latitud') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="longitud" class="block text-sm font-medium">Longitud (opcional)</label>
                    <input id="longitud" type="number" step="0.0000001" min="-180" max="180" wire:model="longitud"
                        class="mt-1 w-full rounded-md border-slate-300">
                    @error('longitud') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="googlePlaceId" class="block text-sm font-medium">Google Place ID (opcional)</label>
                    <input id="googlePlaceId" wire:model="googlePlaceId" class="mt-1 w-full rounded-md border-slate-300">
                    @error('googlePlaceId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    'lunes_viernes' => 'Lunes a viernes',
                    'sabado' => 'Sábado',
                    'domingo' => 'Domingo',
                ] as $grupo => $etiqueta)
                    <div class="rounded-lg border border-slate-200 p-3">
                        <label class="mb-2 flex items-center gap-2 font-medium">
                            <input type="checkbox" wire:model.change="horarios.{{ $grupo }}.activo"
                                class="rounded border-slate-300 text-indigo-600">
                            {{ $etiqueta }}
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="time" aria-label="Apertura {{ $etiqueta }}" wire:model="horarios.{{ $grupo }}.desde"
                                @disabled(! ($horarios[$grupo]['activo'] ?? false))
                                class="w-full rounded-md border-slate-300 text-sm disabled:bg-slate-100">
                            <input type="time" aria-label="Cierre {{ $etiqueta }}" wire:model="horarios.{{ $grupo }}.hasta"
                                @disabled(! ($horarios[$grupo]['activo'] ?? false))
                                class="w-full rounded-md border-slate-300 text-sm disabled:bg-slate-100">
                        </div>
                        @error('horarios.'.$grupo.'.hasta') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            @error('horarios') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <button wire:loading.attr="disabled"
                class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white disabled:opacity-50">
                Guardar ubicación y horario
            </button>
        </form>
    </section>

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Días no laborables</h3>
        <p class="mt-1 text-sm text-slate-600">No se podrán solicitar reservas para las fechas registradas aquí.</p>
        <form wire:submit.prevent="agregarDiaNoLaborable" class="mt-4 grid gap-3 sm:grid-cols-[1fr_2fr_auto] sm:items-end">
            <div>
                <label for="fechaNoLaborable" class="block text-sm font-medium">Fecha</label>
                <input id="fechaNoLaborable" type="date" min="{{ today()->toDateString() }}"
                    wire:model="fechaNoLaborable" class="mt-1 w-full rounded-md border-slate-300">
                @error('fechaNoLaborable') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="motivoNoLaborable" class="block text-sm font-medium">Motivo (opcional)</label>
                <input id="motivoNoLaborable" wire:model="motivoNoLaborable"
                    class="mt-1 w-full rounded-md border-slate-300">
                @error('motivoNoLaborable') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Agregar fecha</button>
        </form>
        <ul class="mt-5 divide-y divide-slate-100">
            @forelse ($diasNoLaborables as $diaNoLaborable)
                <li class="flex items-center justify-between gap-3 py-3">
                    <span class="text-sm text-slate-700">
                        {{ $diaNoLaborable->fecha->format('d/m/Y') }}
                        @if ($diaNoLaborable->motivo)
                            <span class="text-slate-500">· {{ $diaNoLaborable->motivo }}</span>
                        @endif
                    </span>
                    <button type="button" wire:click="eliminarDiaNoLaborable({{ $diaNoLaborable->id }})"
                        class="text-sm text-red-700 underline">Eliminar</button>
                </li>
            @empty
                <li class="py-3 text-sm text-slate-500">No hay fechas no laborables registradas.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">{{ $pruebaEditandoId ? 'Editar prueba' : 'Publicar una prueba' }}</h3>
        <form wire:submit.prevent="guardarPrueba" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="nombrePrueba" class="block text-sm font-medium">Nombre</label>
                <input id="nombrePrueba" wire:model="nombrePrueba" class="mt-1 w-full rounded-md border-slate-300">
                @error('nombrePrueba') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="precioUsd" class="block text-sm font-medium">Precio (USD)</label>
                <input id="precioUsd" type="number" step="0.01" min="0.01" wire:model="precioUsd"
                    class="mt-1 w-full rounded-md border-slate-300">
                @error('precioUsd') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="descripcionPrueba" class="block text-sm font-medium">Descripción (opcional)</label>
                <textarea id="descripcionPrueba" wire:model="descripcionPrueba" rows="2"
                    class="mt-1 w-full rounded-md border-slate-300"></textarea>
                @error('descripcionPrueba') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex gap-2 sm:col-span-2">
                <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Guardar prueba</button>
                @if ($pruebaEditandoId)
                    <button type="button" wire:click="limpiarPrueba" class="rounded-lg border px-4 py-2">Cancelar edición</button>
                @endif
            </div>
        </form>

        <div class="mt-6 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr><th class="px-3 py-2">Prueba</th><th class="px-3 py-2">USD</th><th class="px-3 py-2">Estado</th><th class="px-3 py-2">Acciones</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pruebas as $prueba)
                        <tr>
                            <td class="px-3 py-3">{{ $prueba->nombre }}</td>
                            <td class="px-3 py-3">${{ number_format((float) $prueba->precio_usd, 2) }}</td>
                            <td class="px-3 py-3">{{ $prueba->activa ? 'Publicada' : 'Pausada' }}</td>
                            <td class="space-x-3 px-3 py-3">
                                <button type="button" wire:click="editarPrueba({{ $prueba->id }})" class="text-indigo-700 underline">Editar</button>
                                <button type="button" wire:click="alternarPrueba({{ $prueba->id }})" class="text-indigo-700 underline">
                                    {{ $prueba->activa ? 'Pausar' : 'Publicar' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-5 text-center text-slate-500">Aún no hay pruebas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">
            {{ $metodoPagoEditandoId ? 'Editar destino de pago' : 'Agregar destino de pago' }}
        </h3>
        <form wire:submit.prevent="guardarMetodoPago" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="tipoMetodoPago" class="block text-sm font-medium">Tipo de pago</label>
                <select id="tipoMetodoPago" wire:model.live="tipoMetodoPago"
                    class="mt-1 w-full rounded-md border-slate-300">
                    <option value="transferencia">Transferencia bancaria</option>
                    <option value="pago_movil">Pago móvil</option>
                </select>
                @error('tipoMetodoPago') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="codigoBancoMetodoPago" class="block text-sm font-medium">Banco</label>
                <select id="codigoBancoMetodoPago" wire:model="codigoBancoMetodoPago"
                    class="mt-1 w-full rounded-md border-slate-300">
                    <option value="">Selecciona un banco</option>
                    @foreach ($bancos as $banco)
                        <option value="{{ $banco->codigo }}">{{ $banco->codigo }} · {{ $banco->nombre }}</option>
                    @endforeach
                </select>
                @error('codigoBancoMetodoPago') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="titularMetodoPago" class="block text-sm font-medium">Titular</label>
                <input id="titularMetodoPago" wire:model="titularMetodoPago"
                    class="mt-1 w-full rounded-md border-slate-300">
                @error('titularMetodoPago') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label for="tipoIdentificacionMetodoPago" class="block text-sm font-medium">Tipo ID</label>
                    <select id="tipoIdentificacionMetodoPago" wire:model="tipoIdentificacionMetodoPago"
                        class="mt-1 w-full rounded-md border-slate-300">
                        <option value="V">V</option><option value="E">E</option><option value="J">J</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label for="identificacionMetodoPago" class="block text-sm font-medium">Cédula/RIF</label>
                    <input id="identificacionMetodoPago" wire:model="identificacionMetodoPago"
                        class="mt-1 w-full rounded-md border-slate-300">
                    @error('identificacionMetodoPago') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            @if ($tipoMetodoPago === \App\Models\MetodoPagoLaboratorio::METODO_TRANSFERENCIA)
                <div>
                    <label for="numeroCuentaMetodoPago" class="block text-sm font-medium">Número de cuenta</label>
                    <input id="numeroCuentaMetodoPago" wire:model="numeroCuentaMetodoPago" inputmode="numeric"
                        class="mt-1 w-full rounded-md border-slate-300">
                    @error('numeroCuentaMetodoPago') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @else
                <div>
                    <label for="telefonoMetodoPago" class="block text-sm font-medium">Teléfono de pago móvil</label>
                    <input id="telefonoMetodoPago" wire:model="telefonoMetodoPago" inputmode="tel"
                        class="mt-1 w-full rounded-md border-slate-300">
                    @error('telefonoMetodoPago') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="flex flex-wrap gap-3 sm:col-span-2">
                <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">
                    {{ $metodoPagoEditandoId ? 'Actualizar destino' : 'Agregar destino' }}
                </button>
                @if ($metodoPagoEditandoId)
                    <button type="button" wire:click="limpiarMetodoPago" class="rounded-lg border px-4 py-2">
                        Cancelar edición
                    </button>
                @endif
            </div>
        </form>

        <h4 class="mt-7 font-semibold text-slate-900">Destinos registrados</h4>
        <div class="mt-3 grid gap-3 md:grid-cols-2">
            @forelse ($metodosPago as $metodo)
                <article class="rounded-lg border border-slate-200 p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold">
                                {{ $metodo->metodo === \App\Models\MetodoPagoLaboratorio::METODO_TRANSFERENCIA
                                    ? 'Transferencia bancaria'
                                    : 'Pago móvil' }}
                            </p>
                            <p class="{{ $metodo->activo ? 'text-emerald-700' : 'text-slate-500' }}">
                                {{ $metodo->activo ? 'Activo' : 'Inactivo' }}
                            </p>
                        </div>
                        <div class="flex gap-3">
                            <button type="button" wire:click="editarMetodoPago({{ $metodo->id }})"
                                class="text-indigo-700 underline">Editar</button>
                            <button type="button" wire:click="alternarMetodoPago({{ $metodo->id }})"
                                class="text-indigo-700 underline">
                                {{ $metodo->activo ? 'Desactivar' : 'Activar' }}
                            </button>
                        </div>
                    </div>
                    <p class="mt-2">Banco: {{ $metodo->banco?->nombre ?? 'No disponible' }} ({{ $metodo->codigo_banco }})</p>
                    <p>Titular: {{ $metodo->titular }}</p>
                    <p>{{ $metodo->tipo_identificacion }}-{{ $metodo->identificacion }}</p>
                    @if ($metodo->metodo === \App\Models\MetodoPagoLaboratorio::METODO_TRANSFERENCIA)
                        <p>Cuenta: {{ $metodo->numero_cuenta }}</p>
                    @else
                        <p>Teléfono: {{ $metodo->telefono }}</p>
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-500">Aún no hay destinos de pago registrados.</p>
            @endforelse
        </div>
    </section>
</div>
