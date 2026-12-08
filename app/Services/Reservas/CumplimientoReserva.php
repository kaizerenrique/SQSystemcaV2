<?php

namespace App\Services\Reservas;

use App\Models\Historial;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Controla el ciclo asistencial de una reserva: asistencia del paciente,
 * carga del resultado y entrega al paciente.
 *
 * El estado se recalcula siempre desde los hechos registrados, por lo que
 * las operaciones son idempotentes y no dependen de la interfaz que las invoque.
 */
class CumplimientoReserva
{
    /**
     * Registra que el paciente asistió y la prueba se realizó.
     */
    public function confirmarAsistencia(Reserva $reserva, ?User $responsable = null): void
    {
        DB::transaction(function () use ($reserva, $responsable): void {
            $registro = $this->bloquear($reserva);

            if (! in_array($registro->estado, [Reserva::ESTADO_ACEPTADA, Reserva::ESTADO_COMPLETADA], true)) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se puede confirmar la asistencia de una reserva aceptada.',
                ]);
            }

            if ($registro->estado_cumplimiento === Reserva::CUMPLIMIENTO_NO_ASISTIO) {
                throw ValidationException::withMessages([
                    'reserva' => 'La reserva está marcada como no asistida.',
                ]);
            }

            $fechaHora = $registro->fecha_preferida->format('Y-m-d').' '.$registro->hora_preferida;

            if (now()->lt($fechaHora)) {
                throw ValidationException::withMessages([
                    'reserva' => 'No se puede confirmar la asistencia antes de la cita programada.',
                ]);
            }

            if ($registro->asistencia_confirmada_en === null) {
                $registro->asistencia_confirmada_en = now();
                $registro->atendida_por = $responsable?->id;
                $registro->prueba_realizada_en ??= now();
                $registro->save();
            }

            $this->aplicarEstado($registro);
        });
    }

    /**
     * Marca la inasistencia del paciente. Es una decisión del laboratorio.
     */
    public function marcarNoAsistio(Reserva $reserva, string $motivo): void
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw ValidationException::withMessages([
                'motivo' => 'Indica el motivo de la inasistencia.',
            ]);
        }

        DB::transaction(function () use ($reserva, $motivo): void {
            $registro = $this->bloquear($reserva);

            if ($registro->estado !== Reserva::ESTADO_ACEPTADA) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se puede registrar una inasistencia para una reserva aceptada.',
                ]);
            }

            if ($registro->asistencia_confirmada_en !== null) {
                throw ValidationException::withMessages([
                    'reserva' => 'La asistencia ya fue confirmada para esta reserva.',
                ]);
            }

            if ($registro->resultado_historial_id !== null) {
                throw ValidationException::withMessages([
                    'reserva' => 'No se puede registrar una inasistencia después de adjuntar un resultado.',
                ]);
            }

            $registro->motivo_no_asistio = $motivo;
            $registro->estado_cumplimiento = Reserva::CUMPLIMIENTO_NO_ASISTIO;
            $registro->cumplimiento_completado_en = null;
            $registro->save();
        });
    }

    /**
     * Adjunta (o reemplaza) el documento de resultado de la cita.
     *
     * Un solo PDF cubre la reserva completa. Al reemplazar un documento ya
     * entregado se invalida la entrega, de modo que el paciente reciba el
     * nuevo archivo notificado otra vez.
     */
    public function vincularResultado(Reserva $reserva, Historial $historial, ?User $responsable = null): void
    {
        if ((int) $historial->laboratorio_id !== (int) $reserva->laboratorio_id) {
            throw ValidationException::withMessages([
                'resultado' => 'El documento no pertenece al laboratorio de la reserva.',
            ]);
        }

        DB::transaction(function () use ($reserva, $historial): void {
            $registro = $this->bloquear($reserva);

            if (in_array($registro->estado, [
                Reserva::ESTADO_CANCELADA,
                Reserva::ESTADO_RECHAZADA,
                Reserva::ESTADO_EXPIRADA,
            ], true)) {
                throw ValidationException::withMessages([
                    'resultado' => 'No se puede adjuntar un resultado a una reserva cerrada.',
                ]);
            }

            if ($registro->estado_cumplimiento === Reserva::CUMPLIMIENTO_NO_ASISTIO) {
                throw ValidationException::withMessages([
                    'resultado' => 'La reserva está marcada como no asistida.',
                ]);
            }

            $registro->resultado_historial_id = $historial->id;
            $registro->resultado_subido_en = now();
            $registro->resultado_entregado_en = null;
            $registro->save();

            $this->aplicarEstado($registro);
        });
    }

    /**
     * Marca el resultado como entregado al paciente.
     *
     * La notificación se envía desde la capa que invoca este método: aquí solo
     * se registra el hecho para que el cálculo del estado sea determinista.
     */
    public function entregarResultado(Reserva $reserva): bool
    {
        return DB::transaction(function () use ($reserva): bool {
            $registro = $this->bloquear($reserva);

            if ($registro->resultado_historial_id === null || $registro->resultado_subido_en === null) {
                throw ValidationException::withMessages([
                    'resultado' => 'Debes adjuntar el resultado antes de notificarlo al paciente.',
                ]);
            }

            $notificacionNueva = $registro->resultado_entregado_en === null;

            if ($notificacionNueva) {
                $registro->resultado_entregado_en = now();
                $registro->save();
            }

            $this->aplicarEstado($registro);

            return $notificacionNueva;
        });
    }

    /**
     * Recalcula el estado de cumplimiento a partir de los hechos registrados.
     */
    public function recalcular(Reserva $reserva): void
    {
        DB::transaction(function () use ($reserva): void {
            $this->aplicarEstado($this->bloquear($reserva));
        });
    }

    private function aplicarEstado(Reserva $reserva): void
    {
        if (in_array($reserva->estado, [
            Reserva::ESTADO_CANCELADA,
            Reserva::ESTADO_RECHAZADA,
            Reserva::ESTADO_EXPIRADA,
        ], true)) {
            $reserva->estado_cumplimiento = Reserva::CUMPLIMIENTO_CANCELADA;
            $reserva->cumplimiento_completado_en = null;
            $reserva->save();

            return;
        }

        if ($reserva->estado_cumplimiento === Reserva::CUMPLIMIENTO_NO_ASISTIO && $reserva->motivo_no_asistio) {
            return;
        }

        $estado = match (true) {
            $reserva->resultado_entregado_en !== null && $reserva->asistencia_confirmada_en !== null => Reserva::CUMPLIMIENTO_COMPLETADA,
            $reserva->resultado_subido_en !== null => Reserva::CUMPLIMIENTO_RESULTADO_LISTO,
            $reserva->asistencia_confirmada_en !== null => Reserva::CUMPLIMIENTO_EN_PROCESO,
            in_array($reserva->estado, [Reserva::ESTADO_ACEPTADA, Reserva::ESTADO_COMPLETADA], true) => Reserva::CUMPLIMIENTO_PROGRAMADA,
            default => Reserva::CUMPLIMIENTO_PENDIENTE,
        };

        $reserva->estado_cumplimiento = $estado;
        $reserva->cumplimiento_completado_en = $estado === Reserva::CUMPLIMIENTO_COMPLETADA
            ? ($reserva->cumplimiento_completado_en ?? now())
            : null;
        $reserva->save();
    }

    private function bloquear(Reserva $reserva): Reserva
    {
        return Reserva::query()->lockForUpdate()->findOrFail($reserva->getKey());
    }
}
