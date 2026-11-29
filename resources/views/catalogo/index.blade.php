<x-public-layout title="Catálogo">
    <div class="min-h-screen bg-slate-50 px-4 pb-10 pt-24 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <div class="mb-8">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-sm font-medium text-brand-700 hover:text-brand-800">
                    <img src="{{ asset('plantilla/logo.png') }}" alt="{{ config('app.name') }}" class="h-8 w-8 object-contain">
                    <span>{{ config('app.name', 'Qslab Sistemas') }}</span>
                </a>
                <h1 class="mt-4 text-3xl font-bold tracking-tight text-slate-900">Laboratorios y pruebas</h1>
                <p class="mt-2 text-slate-600">Consulta los servicios disponibles y reserva directamente con un laboratorio.</p>
            </div>
            <livewire:catalogo.lista-laboratorios />
        </div>
    </div>
</x-public-layout>
