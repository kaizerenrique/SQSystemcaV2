<div class="space-y-6">
    @if (session()->has('message'))
        <div class="rounded-lg bg-success-50 p-4 text-sm text-success-800">{{ session('message') }}</div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">{{ $pruebaEditandoId ? 'Editar prueba' : 'Publicar una prueba' }}</h3>
        <form wire:submit.prevent="guardarPrueba" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="nombrePrueba" class="block text-sm font-medium">Nombre</label>
                <input id="nombrePrueba" wire:model="nombrePrueba" class="mt-1 w-full rounded-md border-slate-300">
                @error('nombrePrueba') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="precioUsd" class="block text-sm font-medium">Precio (USD)</label>
                <input id="precioUsd" type="number" step="0.01" min="0.01" wire:model="precioUsd"
                    class="mt-1 w-full rounded-md border-slate-300">
                @error('precioUsd') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="descripcionPrueba" class="block text-sm font-medium">Descripción (opcional)</label>
                <textarea id="descripcionPrueba" wire:model="descripcionPrueba" rows="2"
                    class="mt-1 w-full rounded-md border-slate-300"></textarea>
                @error('descripcionPrueba') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
            </div>
            <div class="flex gap-2 sm:col-span-2">
                <button class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white">Guardar prueba</button>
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
                                <button type="button" wire:click="editarPrueba({{ $prueba->id }})" class="text-brand-600 underline">Editar</button>
                                <button type="button" wire:click="alternarPrueba({{ $prueba->id }})" class="text-brand-600 underline">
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
</div>
