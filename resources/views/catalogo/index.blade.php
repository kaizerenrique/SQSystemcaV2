<x-public-layout title="Catálogo">
    <div class="bg-gradient-to-b from-brand-50 to-slate-50">
        <div class="mx-auto max-w-7xl px-4 pb-10 pt-24 sm:px-6 lg:px-8">
            <nav class="text-sm text-slate-500" aria-label="Ruta de navegación">
                <a href="{{ url('/') }}" class="hover:text-brand-700">Inicio</a>
                <span class="mx-1.5 text-slate-300" aria-hidden="true">/</span>
                <span class="font-medium text-slate-700">Catálogo</span>
            </nav>

            <div class="mt-4 max-w-2xl">
                <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">
                    Laboratorios y pruebas
                </h1>
                <p class="mt-3 text-base text-slate-600">
                    Compara servicios, revisa precios y reserva en línea con el laboratorio que prefieras.
                </p>
            </div>
        </div>
    </div>

    <div class="bg-slate-50">
        <div class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
            <livewire:catalogo.lista-laboratorios />
        </div>
    </div>
</x-public-layout>
