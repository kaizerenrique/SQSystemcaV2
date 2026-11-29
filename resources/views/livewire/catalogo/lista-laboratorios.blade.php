<div>
    {{-- Filtros --}}
    <section class="-mt-6 rounded-xl border border-slate-200 bg-white p-4 shadow-card">
        <div class="grid gap-3 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <label for="buscar-laboratorio" class="mb-1 block text-sm font-medium text-slate-700">
                    Buscar laboratorio
                </label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-400"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input id="buscar-laboratorio" type="search" wire:model.live.debounce.300ms="buscar"
                        class="w-full rounded-lg border-slate-300 pl-10 shadow-sm focus:border-brand-600 focus:ring-brand-600"
                        placeholder="Nombre del laboratorio">
                </div>
            </div>

            <div class="lg:col-span-3">
                <label for="filtro-estado" class="mb-1 block text-sm font-medium text-slate-700">Estado</label>
                <select id="filtro-estado" wire:model.live="estadoId"
                    class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-600 focus:ring-brand-600">
                    <option value="">Todos los estados</option>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id }}">{{ $estado->estado }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="orden-catalogo" class="mb-1 block text-sm font-medium text-slate-700">Ordenar por</label>
                <select id="orden-catalogo" wire:model.live="orden"
                    class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-600 focus:ring-brand-600">
                    <option value="nombre">Nombre (A–Z)</option>
                    <option value="pruebas">Más pruebas disponibles</option>
                    <option value="precio">Menor precio</option>
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
            <p class="text-slate-600">
                <span class="font-semibold text-slate-900">{{ $laboratorios->total() }}</span>
                {{ $laboratorios->total() === 1 ? 'laboratorio disponible' : 'laboratorios disponibles' }}
            </p>

            @if ($hayFiltros)
                <button type="button" wire:click="limpiarFiltros"
                    class="inline-flex items-center gap-1 rounded-full border border-slate-300 px-3 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">
                    Limpiar filtros
                </button>
            @endif
        </div>
    </section>

    {{-- Resultados --}}
    <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($laboratorios as $laboratorio)
            @php
                $apertura = $this->apertura($laboratorio);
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

            <article wire:key="lab-{{ $laboratorio->id }}"
                class="flex flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-card transition hover:border-brand-200 hover:shadow-hover">
                <div class="flex items-start gap-3">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-accent-600 text-base font-semibold text-white">
                        {{ $iniciales ?: 'QL' }}
                    </span>

                    <div class="min-w-0">
                        <h2 class="truncate text-base font-semibold text-slate-900">{{ $laboratorio->nombre }}</h2>
                        <p class="mt-0.5 truncate text-sm text-slate-500">
                            {{ $ubicacion !== '' ? $ubicacion : 'Ubicación no publicada' }}
                        </p>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span @class([
                        'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium',
                        'bg-success-100 text-success-800' => $apertura['estado'] === 'abierto',
                        'bg-slate-100 text-slate-600' => $apertura['estado'] === 'cerrado',
                        'bg-slate-100 text-slate-500' => $apertura['estado'] === 'sin_horario',
                    ])>
                        @if ($apertura['estado'] === 'abierto')
                            <span class="size-1.5 rounded-full bg-success-600" aria-hidden="true"></span>
                        @endif
                        {{ $apertura['etiqueta'] }}
                    </span>

                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">
                        {{ $laboratorio->pruebas_activas_count }} {{ $laboratorio->pruebas_activas_count === 1 ? 'prueba' : 'pruebas' }}
                    </span>
                </div>

                <p class="mt-3 line-clamp-2 text-sm text-slate-600">
                    {{ $laboratorio->direccion ?: 'Dirección no publicada' }}
                </p>

                <div class="mt-auto flex items-end justify-between gap-3 pt-4">
                    <div>
                        @if ($laboratorio->precio_desde !== null)
                            <p class="text-xs text-slate-500">Desde</p>
                            <p class="text-lg font-semibold text-slate-900">
                                ${{ number_format((float) $laboratorio->precio_desde, 2) }}
                                <span class="text-xs font-medium text-slate-500">USD</span>
                            </p>
                        @endif
                    </div>

                    <a href="{{ route('catalogo.laboratorio', $laboratorio) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Ver pruebas
                        <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
            </article>
        @empty
            <div class="md:col-span-2 lg:col-span-3">
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                        <svg class="size-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                    <p class="text-base font-semibold text-slate-900">Sin resultados</p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                        No encontramos laboratorios con esos filtros. Prueba con otro nombre o amplía la búsqueda.
                    </p>
                    @if ($hayFiltros)
                        <button type="button" wire:click="limpiarFiltros"
                            class="mt-5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                            Limpiar filtros
                        </button>
                    @endif
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-8">{{ $laboratorios->links() }}</div>
</div>
