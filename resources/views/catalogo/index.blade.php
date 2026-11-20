<x-guest-layout>
    <div class="min-h-screen bg-slate-50 px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <div class="mb-8">
                <a href="{{ url('/') }}" class="text-sm text-indigo-700 hover:underline">Qslab Sistemas</a>
                <h1 class="mt-4 text-3xl font-bold text-slate-900">Laboratorios y pruebas</h1>
                <p class="mt-2 text-slate-600">Consulta los servicios disponibles y reserva directamente con un laboratorio.</p>
            </div>
            <livewire:catalogo.lista-laboratorios />
        </div>
    </div>
</x-guest-layout>
