<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ([
            ['Laboratorios registrados', $laboratoriosRegistrados],
            ['Pacientes registrados', $personasRegistradas],
            ['Reportes almacenados', $reportesRegistrados],
            ['Usuarios registrados', $usuariosRegistrados],
            ['Inicios de sesión hoy', $iniciosSesionHoy],
            ['Solicitudes API hoy', $solicitudesApiHoy],
        ] as [$label, $value])
            <section class="rounded-lg bg-white p-5 shadow">
                <h3 class="text-sm font-medium text-slate-500">{{ $label }}</h3>
                <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($value) }}</p>
            </section>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-lg bg-white shadow">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="font-semibold text-slate-900">Uso de API por endpoint</h3>
            <p class="mt-1 text-sm text-slate-500">Endpoints con más solicitudes en los últimos 30 días.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase text-slate-500">Método</th>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase text-slate-500">Endpoint</th>
                        <th class="px-5 py-3 text-right text-xs font-medium uppercase text-slate-500">Solicitudes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($topEndpoints as $endpoint)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-sm text-slate-700">{{ $endpoint->method }}</td>
                            <td class="px-5 py-3 font-mono text-sm text-slate-700">{{ $endpoint->endpoint }}</td>
                            <td class="px-5 py-3 text-right text-sm text-slate-700">{{ number_format($endpoint->total_requests) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-6 text-center text-sm text-slate-500">No hay solicitudes registradas en este periodo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-lg bg-white shadow">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="font-semibold text-slate-900">Actividad diaria · últimos 10 días</h3>
            <p class="mt-1 text-sm text-slate-500">Inicios de sesión exitosos y solicitudes a la API.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-medium uppercase text-slate-500">Fecha</th>
                        <th class="px-5 py-3 text-right text-xs font-medium uppercase text-slate-500">Inicios de sesión</th>
                        <th class="px-5 py-3 text-right text-xs font-medium uppercase text-slate-500">Solicitudes API</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @foreach ($dailyStats as $stat)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-sm text-slate-700">{{ $stat['date'] }}</td>
                            <td class="px-5 py-3 text-right text-sm text-slate-700">{{ number_format($stat['logins']) }}</td>
                            <td class="px-5 py-3 text-right text-sm text-slate-700">{{ number_format($stat['api_requests']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    
</div>
