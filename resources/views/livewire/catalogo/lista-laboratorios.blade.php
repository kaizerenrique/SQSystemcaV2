<div>
    <label class="mb-2 block text-sm font-medium text-slate-700" for="buscar-laboratorio">Buscar laboratorio</label>
    <input id="buscar-laboratorio" type="search" wire:model.live.debounce.300ms="buscar"
        class="w-full rounded-lg border-slate-300 shadow-sm sm:max-w-md" placeholder="Nombre del laboratorio">

    <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($laboratorios as $laboratorio)
            <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold text-slate-900">{{ $laboratorio->nombre }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $laboratorio->direccion ?: 'Dirección no publicada' }}</p>
                <p class="mt-3 text-sm text-slate-500">{{ $laboratorio->pruebas_activas_count }} pruebas disponibles</p>
                <a href="{{ route('catalogo.laboratorio', $laboratorio) }}"
                    class="mt-5 inline-flex rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800">
                    Ver catálogo
                </a>
            </article>
        @empty
            <p class="rounded-lg bg-white p-6 text-slate-600">No hay laboratorios con pruebas publicadas.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $laboratorios->links() }}</div>
</div>
