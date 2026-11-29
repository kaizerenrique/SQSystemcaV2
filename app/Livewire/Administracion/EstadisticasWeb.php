<?php

namespace App\Livewire\Administracion;

use App\Models\Historial;
use App\Models\Laboratorio;
use App\Models\Persona;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class EstadisticasWeb extends Component
{
    public string $periodo = '30';

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('Administrador'), 403);
    }

    public function updatedPeriodo(): void
    {
        $this->periodo = in_array($this->periodo, ['7', '30', '90'], true) ? $this->periodo : '30';
    }

    public function render(): View
    {
        $dias = (int) $this->periodo;
        $desde = now()->subDays($dias - 1)->startOfDay();

        $activityStartDate = today()->subDays(9);
        $activityDateFrom = $activityStartDate->toDateString();
        $endDate = today();
        $endpointDateFrom = $endDate->copy()->subDays(29)->toDateString();
        $dateTo = $endDate->toDateString();

        $loginCounts = DB::table('daily_login_stats')
            ->whereBetween('date', [$activityDateFrom, $dateTo])
            ->pluck('successful_logins', 'date');

        $apiCounts = DB::table('daily_api_usages')
            ->whereBetween('date', [$activityDateFrom, $dateTo])
            ->select('date', DB::raw('SUM(request_count) as total_requests'))
            ->groupBy('date')
            ->pluck('total_requests', 'date');

        $dailyStats = collect(range(0, 9))->map(function (int $offset) use ($activityStartDate, $loginCounts, $apiCounts): array {
            $date = $activityStartDate->copy()->addDays($offset);
            $dateKey = $date->toDateString();

            return [
                'date' => $date->format('d/m/Y'),
                'day' => $date->translatedFormat('D'),
                'logins' => (int) ($loginCounts[$dateKey] ?? 0),
                'api_requests' => (int) ($apiCounts[$dateKey] ?? 0),
            ];
        });

        $topEndpoints = DB::table('daily_api_usages')
            ->whereBetween('date', [$endpointDateFrom, $dateTo])
            ->select('endpoint', 'method', DB::raw('SUM(request_count) as total_requests'))
            ->groupBy('endpoint', 'method')
            ->orderByDesc('total_requests')
            ->limit(8)
            ->get();

        $entregas = $this->entregasDelPeriodo($desde);
        $horasPorLaboratorio = $this->promedioHorasPorLaboratorio($entregas);

        $laboratorios = $this->metricasPorLaboratorio($desde, $horasPorLaboratorio);

        $resumen = [
            'sin_configurar' => $laboratorios->where('estado', 'sin_configurar')->count(),
            'operando' => $laboratorios->where('estado', 'operando')->count(),
            'en_marcha' => $laboratorios->where('estado', 'en_marcha')->count(),
            'sin_actividad' => $laboratorios->where('estado', 'sin_actividad')->count(),
        ];

        $creadasPeriodo = Reserva::query()->where('created_at', '>=', $desde)->count();
        $completadasDelCohorte = Reserva::query()
            ->where('created_at', '>=', $desde)
            ->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_COMPLETADA)
            ->count();

        $atascadas = Reserva::query()
            ->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_EN_PROCESO)
            ->where('asistencia_confirmada_en', '<=', now()->subDays(7))
            ->count();

        return view('livewire.administracion.estadisticas-web', [
            'periodo' => $dias,
            'laboratoriosRegistrados' => Laboratorio::query()->count(),
            'personasRegistradas' => Persona::query()->count(),
            'reportesRegistrados' => Historial::query()->count(),
            'usuariosRegistrados' => User::query()->count(),
            'iniciosSesionHoy' => (int) ($loginCounts[$dateTo] ?? 0),
            'solicitudesApiHoy' => (int) DB::table('daily_api_usages')->where('date', $dateTo)->sum('request_count'),
            'dailyStats' => $dailyStats,
            'topEndpoints' => $topEndpoints,
            'laboratorios' => $laboratorios,
            'resumenLaboratorios' => $resumen,
            'reservasPeriodo' => $laboratorios->sum('reservas_periodo'),
            'completadasPeriodo' => $laboratorios->sum('completadas_periodo'),
            'tasaCompletitud' => $creadasPeriodo > 0 ? (int) round($completadasDelCohorte / $creadasPeriodo * 100) : null,
            'tiempoMedioHoras' => $entregas->isEmpty() ? null : (int) round($entregas->avg('horas')),
            'reservasAtascadas' => $atascadas,
            'porNotificarTotal' => $laboratorios->sum('por_notificar'),
        ]);
    }

    /**
     * Reservas completadas en el periodo con el tiempo entre cita y entrega.
     */
    private function entregasDelPeriodo($desde): Collection
    {
        return Reserva::query()
            ->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_COMPLETADA)
            ->where('cumplimiento_completado_en', '>=', $desde)
            ->get(['laboratorio_id', 'fecha_preferida', 'hora_preferida', 'resultado_entregado_en'])
            ->map(fn (Reserva $reserva): array => [
                'laboratorio_id' => $reserva->laboratorio_id,
                'horas' => $this->horasHastaEntrega($reserva),
            ]);
    }

    /**
     * @return Collection<int, int>
     */
    private function promedioHorasPorLaboratorio(Collection $entregas): Collection
    {
        return $entregas
            ->groupBy('laboratorio_id')
            ->map(fn (Collection $grupo): int => (int) round($grupo->avg('horas')));
    }

    private function horasHastaEntrega(Reserva $reserva): int
    {
        if ($reserva->resultado_entregado_en === null) {
            return 0;
        }

        $cita = $reserva->fecha_preferida->copy()->setTimeFromTimeString($reserva->hora_preferida);

        return max(0, (int) round($cita->diffInHours($reserva->resultado_entregado_en)));
    }

    private function metricasPorLaboratorio($desde, Collection $horasPorLaboratorio): Collection
    {
        return Laboratorio::query()
            ->withCount([
                'pruebas as pruebas_publicadas' => fn ($query) => $query->where('activa', true),
                'reservas as reservas_periodo' => fn ($query) => $query->where('created_at', '>=', $desde),
                'reservas as completadas_periodo' => fn ($query) => $query
                    ->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_COMPLETADA)
                    ->where('cumplimiento_completado_en', '>=', $desde),
                'reservas as pendientes_resultado' => fn ($query) => $query
                    ->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_EN_PROCESO),
                'reservas as por_notificar' => fn ($query) => $query
                    ->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_RESULTADO_LISTO),
                'reservas as abiertas' => fn ($query) => $query->whereIn('estado_cumplimiento', [
                    Reserva::CUMPLIMIENTO_PENDIENTE,
                    Reserva::CUMPLIMIENTO_PROGRAMADA,
                    Reserva::CUMPLIMIENTO_EN_PROCESO,
                    Reserva::CUMPLIMIENTO_RESULTADO_LISTO,
                ]),
            ])
            ->withMax('reservas as ultima_reserva_en', 'created_at')
            ->orderBy('nombre')
            ->get()
            ->map(function (Laboratorio $laboratorio) use ($horasPorLaboratorio): array {
                $estado = match (true) {
                    $laboratorio->pruebas_publicadas === 0 => 'sin_configurar',
                    $laboratorio->completadas_periodo > 0 => 'operando',
                    $laboratorio->abiertas > 0 => 'en_marcha',
                    default => 'sin_actividad',
                };

                return [
                    'id' => $laboratorio->id,
                    'nombre' => $laboratorio->nombre,
                    'pruebas_publicadas' => $laboratorio->pruebas_publicadas,
                    'reservas_periodo' => $laboratorio->reservas_periodo,
                    'completadas_periodo' => $laboratorio->completadas_periodo,
                    'pendientes_resultado' => $laboratorio->pendientes_resultado,
                    'por_notificar' => $laboratorio->por_notificar,
                    'abiertas' => $laboratorio->abiertas,
                    'horas_promedio' => $horasPorLaboratorio[$laboratorio->id] ?? null,
                    'ultima_reserva_en' => $laboratorio->ultima_reserva_en,
                    'estado' => $estado,
                ];
            })
            ->sortBy([
                fn ($a, $b) => $this->pesoEstado($a['estado']) <=> $this->pesoEstado($b['estado']),
                fn ($a, $b) => $b['completadas_periodo'] <=> $a['completadas_periodo'],
                fn ($a, $b) => $b['reservas_periodo'] <=> $a['reservas_periodo'],
            ])
            ->values();
    }

    private function pesoEstado(string $estado): int
    {
        return match ($estado) {
            'sin_configurar' => 0,
            'en_marcha' => 1,
            'operando' => 2,
            default => 3,
        };
    }
}
