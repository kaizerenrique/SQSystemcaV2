<?php

namespace App\Livewire\Administracion;

use App\Models\Historial;
use App\Models\Laboratorio;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class EstadisticasWeb extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('Administrador'), 403);
    }

    public function render(): View
    {
        $activityStartDate = today()->subDays(9);
        $endDate = today();
        $activityDateFrom = $activityStartDate->toDateString();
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
                'logins' => (int) ($loginCounts[$dateKey] ?? 0),
                'api_requests' => (int) ($apiCounts[$dateKey] ?? 0),
            ];
        });

        $topEndpoints = DB::table('daily_api_usages')
            ->whereBetween('date', [$endpointDateFrom, $dateTo])
            ->select('endpoint', 'method', DB::raw('SUM(request_count) as total_requests'))
            ->groupBy('endpoint', 'method')
            ->orderByDesc('total_requests')
            ->limit(10)
            ->get();

        return view('livewire.administracion.estadisticas-web', [
            'laboratoriosRegistrados' => Laboratorio::query()->count(),
            'personasRegistradas' => Persona::query()->count(),
            'reportesRegistrados' => Historial::query()->count(),
            'usuariosRegistrados' => User::query()->count(),
            'iniciosSesionHoy' => (int) ($loginCounts[$dateTo] ?? 0),
            'solicitudesApiHoy' => (int) DB::table('daily_api_usages')
                ->where('date', $dateTo)
                ->sum('request_count'),
            'dailyStats' => $dailyStats,
            'topEndpoints' => $topEndpoints,
        ]);
    }
}
