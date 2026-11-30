@php
    $estadosLaboratorio = [
        'operando' => ['label' => 'Operando', 'class' => 'bg-success-100 text-success-800', 'dot' => 'bg-success-500'],
        'en_marcha' => ['label' => 'En marcha', 'class' => 'bg-warning-100 text-warning-800', 'dot' => 'bg-warning-500'],
        'sin_actividad' => ['label' => 'Sin actividad', 'class' => 'bg-slate-100 text-slate-700', 'dot' => 'bg-slate-400'],
        'sin_configurar' => ['label' => 'Sin configurar', 'class' => 'bg-danger-100 text-danger-800', 'dot' => 'bg-danger-500'],
    ];

    $totalLabs = array_sum($resumenLaboratorios) ?: 1;
    $maxActividad = max(1, (int) $dailyStats->max('api_requests'), (int) $dailyStats->max('logins'));
@endphp

<div class="space-y-6">
    {{-- Encabezado y periodo --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold tracking-tight text-slate-900">Actividad de los laboratorios</h2>
            <p class="mt-1 text-sm text-slate-600">
                Reservas, cumplimiento y tiempos de entrega en los últimos {{ $periodo }} días.
            </p>
        </div>

        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-1" role="group" aria-label="Periodo">
            @foreach (['7' => '7 días', '30' => '30 días', '90' => '90 días'] as $valor => $etiqueta)
                <button type="button" wire:click="$set('periodo', '{{ $valor }}')"
                    @class([
                        'rounded-md px-3 py-1.5 text-sm font-medium transition',
                        'bg-brand-600 text-white' => (string) $periodo === $valor,
                        'text-slate-600 hover:bg-slate-50' => (string) $periodo !== $valor,
                    ])
                    @if ((string) $periodo === $valor) aria-current="true" @endif>
                    {{ $etiqueta }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Indicadores principales --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat
            label="Laboratorios operando"
            :value="$resumenLaboratorios['operando'].' / '.array_sum($resumenLaboratorios)"
            variant="success"
            :hint="$resumenLaboratorios['sin_configurar'] > 0
                ? $resumenLaboratorios['sin_configurar'].' sin configurar (no pueden recibir reservas)'
                : 'Todos los laboratorios pueden operar'">
            <x-slot name="icon">
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot>
        </x-ui.stat>

        <x-ui.stat label="Reservas en el periodo" :value="number_format($reservasPeriodo)" variant="brand"
            :hint="$completadasPeriodo.' completadas con resultado entregado'">
            <x-slot name="icon">
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
            </x-slot>
        </x-ui.stat>

        <x-ui.stat
            label="Tasa de cierre"
            :value="$tasaCompletitud === null ? '—' : $tasaCompletitud.' %'"
            variant="accent"
            hint="Reservas del periodo ya entregadas">
            <x-slot name="icon">
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
            </x-slot>
        </x-ui.stat>

        <x-ui.stat
            label="Tiempo medio de entrega"
            :value="$tiempoMedioHoras === null ? '—' : $tiempoMedioHoras.' h'"
            variant="info"
            :hint="$tiempoMedioHoras === null
                ? 'Sin entregas registradas en el periodo'
                : 'Desde la cita hasta el resultado entregado'">
            <x-slot name="icon">
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot>
        </x-ui.stat>
    </div>

    {{-- Alertas operativas --}}
    @if ($reservasAtascadas > 0 || $porNotificarTotal > 0)
        <div class="grid gap-4 sm:grid-cols-2">
            @if ($reservasAtascadas > 0)
                <div class="flex items-start gap-3 rounded-xl border border-warning-200 bg-warning-50 p-4">
                    <svg class="mt-0.5 size-5 shrink-0 text-warning-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-warning-900">{{ $reservasAtascadas }} reserva(s) sin resultado</p>
                        <p class="mt-1 text-sm text-warning-800">Con asistencia confirmada hace más de 7 días.</p>
                    </div>
                </div>
            @endif

            @if ($porNotificarTotal > 0)
                <div class="flex items-start gap-3 rounded-xl border border-info-200 bg-info-50 p-4">
                    <svg class="mt-0.5 size-5 shrink-0 text-info-700" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-info-700">{{ $porNotificarTotal }} resultado(s) sin notificar</p>
                        <p class="mt-1 text-sm text-info-700">El PDF llegó pero el paciente aún no fue avisado.</p>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Salud de la red --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base font-semibold text-slate-900">Salud de la red</h3>
            <p class="text-xs text-slate-500">Distribución de {{ array_sum($resumenLaboratorios) }} laboratorios</p>
        </div>

        <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-slate-100" role="img"
            aria-label="Distribución de laboratorios por estado">
            @foreach ($estadosLaboratorio as $clave => $meta)
                @if ($resumenLaboratorios[$clave] > 0)
                    <div class="{{ $meta['dot'] }} h-full" style="width: {{ round($resumenLaboratorios[$clave] / $totalLabs * 100, 2) }}%"></div>
                @endif
            @endforeach
        </div>

        <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($estadosLaboratorio as $clave => $meta)
                <li class="flex items-center gap-2 text-sm">
                    <span class="size-2.5 shrink-0 rounded-full {{ $meta['dot'] }}" aria-hidden="true"></span>
                    <span class="text-slate-600">{{ $meta['label'] }}</span>
                    <span class="ml-auto font-semibold text-slate-900">{{ $resumenLaboratorios[$clave] }}</span>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Actividad de la plataforma --}}
    <div class="grid gap-6 lg:grid-cols-5">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-card lg:col-span-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-semibold text-slate-900">Actividad de la plataforma</h3>
                <div class="flex items-center gap-3 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-brand-500" aria-hidden="true"></span>Sesiones</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-accent-500" aria-hidden="true"></span>API</span>
                </div>
            </div>

            <div class="mt-5 flex h-40 items-end gap-2">
                @foreach ($dailyStats as $dia)
                    <div class="flex flex-1 flex-col items-center gap-2">
                        <div class="flex h-32 w-full items-end justify-center gap-1">
                            <div class="w-2.5 rounded-t bg-brand-500" title="{{ $dia['logins'] }} sesiones"
                                style="height: {{ max(2, round($dia['logins'] / $maxActividad * 100)) }}%"></div>
                            <div class="w-2.5 rounded-t bg-accent-500" title="{{ $dia['api_requests'] }} solicitudes"
                                style="height: {{ max(2, round($dia['api_requests'] / $maxActividad * 100)) }}%"></div>
                        </div>
                        <span class="text-[11px] text-slate-500">{{ $dia['day'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-card lg:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-base font-semibold text-slate-900">Endpoints más usados</h3>
                <p class="mt-0.5 text-sm text-slate-500">Últimos 30 días.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-5 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">Método</th>
                            <th scope="col" class="px-5 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">Endpoint</th>
                            <th scope="col" class="px-5 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($topEndpoints as $endpoint)
                            <tr>
                                <td class="px-5 py-2.5">
                                    <span class="inline-flex rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-700">{{ $endpoint->method }}</span>
                                </td>
                                <td class="px-5 py-2.5 font-mono text-xs text-slate-700">{{ $endpoint->endpoint }}</td>
                                <td class="px-5 py-2.5 text-right text-slate-700">{{ number_format($endpoint->total_requests) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-6 text-center text-sm text-slate-500">Sin solicitudes registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Totales de la plataforma --}}
    <section>
        <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Totales de la plataforma</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <x-ui.stat label="Laboratorios registrados" :value="number_format($laboratoriosRegistrados)" variant="neutral" />
            <x-ui.stat label="Pacientes registrados" :value="number_format($personasRegistradas)" variant="neutral" />
            <x-ui.stat label="Reportes almacenados" :value="number_format($reportesRegistrados)" variant="neutral" />
            <x-ui.stat label="Inicios de sesión hoy" :value="number_format($iniciosSesionHoy)" variant="neutral" />
            <x-ui.stat label="Solicitudes API hoy" :value="number_format($solicitudesApiHoy)" variant="neutral" />
        </div>
    </section>

    {{-- Detalle por laboratorio --}}
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-card">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Rendimiento por laboratorio</h3>
                <p class="mt-0.5 text-sm text-slate-500">Ordenados por atención requerida.</p>
            </div>
            <p class="text-xs text-slate-500">Últimos {{ $periodo }} días</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th scope="col" class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Laboratorio</th>
                        <th scope="col" class="px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Estado</th>
                        <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Pruebas</th>
                        <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Reservas</th>
                        <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Completadas</th>
                        <th scope="col" class="hidden px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500 md:table-cell">Pendientes</th>
                        <th scope="col" class="hidden px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500 lg:table-cell">Entrega media</th>
                        <th scope="col" class="hidden px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500 lg:table-cell">Última reserva</th>
                        <th scope="col" class="hidden px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500 xl:table-cell">Actividad API</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($laboratoriosPaginados as $laboratorio)
                        @php($meta = $estadosLaboratorio[$laboratorio['estado']])
                        <tr wire:key="lab-{{ $laboratorio['id'] }}" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900">{{ $laboratorio['nombre'] }}</p>
                                @if ($laboratorio['abiertas'] > 0)
                                    <p class="text-xs text-slate-500">{{ $laboratorio['abiertas'] }} reserva(s) abierta(s)</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-500 xl:hidden">
                                    API: {{ $laboratorio['ultima_actividad_api']
                                        ? \Illuminate\Support\Carbon::parse($laboratorio['ultima_actividad_api'])->locale('es')->diffForHumans()
                                        : 'sin registro' }}
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $meta['class'] }}">
                                    {{ $meta['label'] }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right text-slate-700">{{ $laboratorio['pruebas_publicadas'] }}</td>
                            <td class="px-5 py-3 text-right text-slate-700">{{ $laboratorio['reservas_periodo'] }}</td>
                            <td class="px-5 py-3 text-right">
                                <span @class([
                                    'font-semibold',
                                    'text-success-700' => $laboratorio['completadas_periodo'] > 0,
                                    'text-slate-400' => $laboratorio['completadas_periodo'] === 0,
                                ])>{{ $laboratorio['completadas_periodo'] }}</span>
                            </td>
                            <td class="hidden px-5 py-3 text-right md:table-cell">
                                @if ($laboratorio['pendientes_resultado'] > 0 || $laboratorio['por_notificar'] > 0)
                                    <span class="text-warning-700">{{ $laboratorio['pendientes_resultado'] }}</span>
                                    <span class="text-slate-300">/</span>
                                    <span class="text-info-700">{{ $laboratorio['por_notificar'] }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3 text-right text-slate-700 lg:table-cell">
                                {{ $laboratorio['horas_promedio'] === null ? '—' : $laboratorio['horas_promedio'].' h' }}
                            </td>
                            <td class="hidden px-5 py-3 text-right text-slate-500 lg:table-cell">
                                {{ $laboratorio['ultima_reserva_en'] ? \Illuminate\Support\Carbon::parse($laboratorio['ultima_reserva_en'])->format('d/m/Y') : '—' }}
                            </td>
                            <td class="hidden px-5 py-3 text-right xl:table-cell">
                                @if ($laboratorio['ultima_actividad_api'])
                                    @php($ultimaApi = \Illuminate\Support\Carbon::parse($laboratorio['ultima_actividad_api']))
                                    <span class="text-slate-700" title="{{ $ultimaApi->format('d/m/Y H:i') }}">
                                        {{ $ultimaApi->locale('es')->diffForHumans() }}
                                    </span>
                                    <p class="text-xs text-slate-400">{{ $ultimaApi->format('d/m/Y H:i') }}</p>
                                @else
                                    <span class="text-slate-400">Sin registro</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-8 text-center text-sm text-slate-500">
                                No hay laboratorios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">
                @if ($laboratoriosPaginados->isNotEmpty())
                    Mostrando {{ $laboratoriosPaginados->firstItem() }}–{{ $laboratoriosPaginados->lastItem() }}
                    de {{ $laboratoriosPaginados->total() }} laboratorios
                @else
                    Sin laboratorios
                @endif
            </p>

            <div class="flex items-center gap-2">
                <label for="porPagina" class="text-xs text-slate-500">Filas por página</label>
                <select id="porPagina" wire:model.live="porPagina"
                    class="rounded-md border-slate-300 bg-white py-1 pl-2 pr-7 text-xs text-slate-700 focus:border-brand-500 focus:ring-brand-500">
                    @foreach ([10, 25, 50] as $opcion)
                        <option value="{{ $opcion }}">{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($laboratoriosPaginados->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $laboratoriosPaginados->links() }}
            </div>
        @endif

        <p class="border-t border-slate-100 bg-slate-50/60 px-5 py-3 text-xs text-slate-500">
            Pendientes: <span class="text-warning-700">en espera de resultado</span> /
            <span class="text-info-700">por notificar al paciente</span>.
        </p>
    </section>
</div>
