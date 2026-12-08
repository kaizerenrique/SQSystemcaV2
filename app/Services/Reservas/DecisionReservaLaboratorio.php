<?php

namespace App\Services\Reservas;

use App\Models\Reserva;
use App\Models\ReservaPago;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecisionReservaLaboratorio
{
    public function aceptar(Reserva $reserva): Reserva
    {
        return DB::transaction(function () use ($reserva): Reserva {
            $registro = $this->bloquear($reserva);

            if (
                $registro->estado !== Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO
                || ! $registro->pagos()->where('estado', ReservaPago::ESTADO_VERIFICADO)->exists()
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se puede confirmar una reserva con el pago verificado.',
                ]);
            }

            $registro->update([
                'estado' => Reserva::ESTADO_ACEPTADA,
                'respuesta_laboratorio_en' => now(),
                'observacion_laboratorio' => null,
            ]);

            return $registro->fresh();
        });
    }

    public function rechazar(Reserva $reserva, string $observacion): Reserva
    {
        $observacion = trim($observacion);

        if ($observacion === '') {
            throw ValidationException::withMessages([
                'observacion' => 'Indica el motivo del rechazo.',
            ]);
        }

        return DB::transaction(function () use ($reserva, $observacion): Reserva {
            $registro = $this->bloquear($reserva);

            if (
                $registro->estado !== Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO
                || ! $registro->pagos()->where('estado', ReservaPago::ESTADO_VERIFICADO)->exists()
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se puede rechazar una reserva con el pago verificado.',
                ]);
            }

            $registro->update([
                'estado' => Reserva::ESTADO_RECHAZADA,
                'respuesta_laboratorio_en' => now(),
                'observacion_laboratorio' => $observacion,
            ]);
            $registro->pagos()
                ->where('estado', ReservaPago::ESTADO_VERIFICADO)
                ->update(['estado' => ReservaPago::ESTADO_REEMBOLSO_PENDIENTE]);

            return $registro->fresh();
        });
    }

    private function bloquear(Reserva $reserva): Reserva
    {
        return Reserva::query()
            ->where('laboratorio_id', $reserva->laboratorio_id)
            ->lockForUpdate()
            ->findOrFail($reserva->id);
    }
}
