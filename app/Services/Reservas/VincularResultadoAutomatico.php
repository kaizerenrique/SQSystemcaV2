<?php

namespace App\Services\Reservas;

use App\Models\Historial;
use App\Models\Reserva;
use Illuminate\Database\Eloquent\Collection;

/**
 * Vincula automáticamente un resultado subido por la aplicación de laboratorio
 * con la reserva que le corresponde.
 *
 * La aplicación de escritorio sube el PDF por persona, sin conocer el id de la
 * reserva, por lo que el vínculo se resuelve por laboratorio, paciente y fecha
 * de la cita. Si la coincidencia es ambigua no se vincula nada: la reserva
 * permanece pendiente en lugar de asociarse a un documento equivocado.
 */
class VincularResultadoAutomatico
{
    public function __construct(private CumplimientoReserva $cumplimiento) {}

    public function intentar(Historial $historial): ?Reserva
    {
        $candidatas = $this->candidatas($historial);

        if ($candidatas->isEmpty()) {
            return null;
        }

        $reserva = $candidatas->count() === 1
            ? $candidatas->first()
            : $this->candidataPorAsistencia($candidatas);

        if ($reserva === null) {
            return null;
        }

        $this->cumplimiento->vincularResultado($reserva, $historial);

        return $reserva;
    }

    /**
     * Reservas abiertas del mismo laboratorio y paciente, sin resultado previo,
     * con cita ya transcurrida en los últimos 30 días.
     *
     * @return Collection<int, Reserva>
     */
    private function candidatas(Historial $historial): Collection
    {
        $persona = $historial->persona;

        if ($persona === null) {
            return new Collection;
        }

        return Reserva::query()
            ->where('laboratorio_id', $historial->laboratorio_id)
            ->whereNull('resultado_historial_id')
            ->whereIn('estado', [Reserva::ESTADO_ACEPTADA, Reserva::ESTADO_COMPLETADA])
            ->whereNotIn('estado_cumplimiento', [
                Reserva::CUMPLIMIENTO_NO_ASISTIO,
                Reserva::CUMPLIMIENTO_CANCELADA,
            ])
            ->whereDate('fecha_preferida', '>=', now()->subDays(30)->toDateString())
            ->whereDate('fecha_preferida', '<=', now()->toDateString())
            ->where(function ($query) use ($persona): void {
                $query->where('persona_id', $persona->id)
                    ->orWhere(function ($query) use ($persona): void {
                        $query->whereNull('persona_id')
                            ->where('paciente_cedula', $persona->cedula)
                            ->where('paciente_nacionalidad', $persona->nacionalidad);
                    });
            })
            ->orderByDesc('fecha_preferida')
            ->get();
    }

    /**
     * Con varias reservas compatibles, se prefiere la que ya tiene asistencia
     * confirmada, siempre que sea una sola.
     *
     * @param  Collection<int, Reserva>  $candidatas
     */
    private function candidataPorAsistencia(Collection $candidatas): ?Reserva
    {
        $conAsistencia = $candidatas->filter(
            fn (Reserva $reserva): bool => $reserva->asistencia_confirmada_en !== null
        );

        return $conAsistencia->count() === 1 ? $conAsistencia->first() : null;
    }
}
