<div class="space-y-6">
    @if (session()->has('message'))
        <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('message') }}</div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">Dirección y horario</h3>
        <form wire:submit.prevent="guardarUbicacion" class="mt-4 space-y-4">
            <div>
                <label for="direccion" class="block text-sm font-medium">Dirección de atención</label>
                <textarea id="direccion" wire:model="direccion" rows="2" class="mt-1 w-full rounded-md border-slate-300"></textarea>
                @error('direccion') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'] as $dia)
                    <div class="rounded-lg border border-slate-200 p-3">
                        <p class="mb-2 font-medium capitalize">{{ $dia }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="time" aria-label="Apertura {{ $dia }}" wire:model="horarios.{{ $dia }}.desde"
                                class="w-full rounded-md border-slate-300 text-sm">
                            <input type="time" aria-label="Cierre {{ $dia }}" wire:model="horarios.{{ $dia }}.hasta"
                                class="w-full rounded-md border-slate-300 text-sm">
                        </div>
                        @error('horarios.'.$dia.'.hasta') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>
            @error('horarios') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Guardar ubicación y horario</button>
        </form>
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

    <section class="grid gap-6 lg:grid-cols-2">
        @foreach ([
            ['transferencia', 'transferencia', 'Datos para transferencia'],
            ['pago_movil', 'pagoMovil', 'Datos para pago móvil'],
        ] as [$tipo, $propiedad, $titulo])
            <form wire:submit.prevent="guardarMetodo('{{ $tipo }}')" class="rounded-xl bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900">{{ $titulo }}</h3>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="block text-sm font-medium">Titular</label>
                        <input wire:model="{{ $propiedad }}.titular" class="mt-1 w-full rounded-md border-slate-300">
                        @error($propiedad.'.titular') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-sm font-medium">Tipo ID</label>
                            <select wire:model="{{ $propiedad }}.tipo_identificacion" class="mt-1 w-full rounded-md border-slate-300">
                                <option value="V">V</option><option value="E">E</option><option value="J">J</option>
                            </select>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-medium">Cédula/RIF</label>
                            <input wire:model="{{ $propiedad }}.identificacion" class="mt-1 w-full rounded-md border-slate-300">
                            @error($propiedad.'.identificacion') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Código de banco (4 dígitos)</label>
                        <input wire:model="{{ $propiedad }}.codigo_banco" inputmode="numeric" class="mt-1 w-full rounded-md border-slate-300">
                        @error($propiedad.'.codigo_banco') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @if ($tipo === 'transferencia')
                        <div>
                            <label class="block text-sm font-medium">Número de cuenta</label>
                            <input wire:model="{{ $propiedad }}.numero_cuenta" inputmode="numeric" class="mt-1 w-full rounded-md border-slate-300">
                            @error($propiedad.'.numero_cuenta') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div>
                            <label class="block text-sm font-medium">Teléfono</label>
                            <input wire:model="{{ $propiedad }}.telefono" inputmode="tel" class="mt-1 w-full rounded-md border-slate-300">
                            @error($propiedad.'.telefono') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
                <div class="mt-4 flex flex-wrap gap-3">
                    <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Guardar método</button>
                    @if ($metodos->has($tipo) && $metodos->get($tipo)->activo)
                        <button type="button" wire:click="desactivarMetodo('{{ $tipo }}')" class="rounded-lg border px-4 py-2">
                            Desactivar
                        </button>
                    @endif
                </div>
                @if ($metodos->has($tipo))
                    <p class="mt-3 text-sm {{ $metodos->get($tipo)->activo ? 'text-emerald-700' : 'text-slate-500' }}">
                        {{ $metodos->get($tipo)->activo ? 'Activo' : 'Inactivo' }}
                    </p>
                @endif
            </form>
        @endforeach
    </section>
</div>
