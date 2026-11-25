<?php

namespace App\Livewire\Laboratorio;

use App\Mail\ReembolsoRegistrado;
use App\Mail\ReservaCancelada;
use App\Models\Reserva;
use App\Models\ReservaPago;
use App\Services\Reservas\TasaBcvService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class GestionReservas extends Component
{
    use WithPagination;

    public array $motivosComprobante = [];

    public array $motivosRechazoReserva = [];

    public array $motivosCancelacion = [];

    public array $referenciasReembolso = [];

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('Laboratorio') && auth()->user()->laboratorio, 403);
    }

    public function verificarPago(int $pagoId, TasaBcvService $tasaBcv): void
    {
        DB::transaction(function () use ($pagoId, $tasaBcv): void {
            $laboratorioId = auth()->user()->laboratorio->id;
            $pagoReferencia = ReservaPago::query()
                ->where('laboratorio_id', $laboratorioId)
                ->findOrFail($pagoId);
            $reserva = Reserva::query()
                ->where('laboratorio_id', $laboratorioId)
                ->lockForUpdate()
                ->findOrFail($pagoReferencia->reserva_id);
            $pago = ReservaPago::query()
                ->where('laboratorio_id', auth()->user()->laboratorio->id)
                ->where('reserva_id', $reserva->id)
                ->lockForUpdate()
                ->findOrFail($pagoId);

            if (
                $pago->estado !== ReservaPago::ESTADO_COMPROBANTE_RECIBIDO
                || $reserva->estado !== Reserva::ESTADO_PENDIENTE_PAGO
            ) {
                throw ValidationException::withMessages([
                    'pago' => 'El comprobante ya fue procesado o no está disponible.',
                ]);
            }

            if (! $pago->comprobante_path || ! Storage::disk('local')->exists($pago->comprobante_path)) {
                throw ValidationException::withMessages([
                    'pago' => 'No se encuentra el archivo del comprobante para verificarlo.',
                ]);
            }

            if ($tasaBcv->aCentimos((string) $pago->monto_bs) !== $tasaBcv->aCentimos((string) $reserva->total_bs)) {
                throw ValidationException::withMessages([
                    'pago' => 'El monto registrado no coincide con la cotización. No se puede verificar automáticamente.',
                ]);
            }

            $pago->update([
                'estado' => ReservaPago::ESTADO_VERIFICADO,
                'revisado_por' => auth()->id(),
                'verificado_en' => now(),
            ]);

            $reserva->update([
                'estado' => Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
            ]);
        });
    }

    public function rechazarComprobante(int $pagoId): void
    {
        $campoMotivo = "motivosComprobante.{$pagoId}";
        $this->validate([$campoMotivo => ['required', 'string', 'min:4', 'max:1000']]);

        DB::transaction(function () use ($pagoId): void {
            $laboratorioId = auth()->user()->laboratorio->id;
            $pagoReferencia = ReservaPago::query()
                ->where('laboratorio_id', $laboratorioId)
                ->findOrFail($pagoId);
            $reserva = Reserva::query()
                ->where('laboratorio_id', $laboratorioId)
                ->lockForUpdate()
                ->findOrFail($pagoReferencia->reserva_id);
            $pago = ReservaPago::query()
                ->where('laboratorio_id', $laboratorioId)
                ->where('reserva_id', $reserva->id)
                ->lockForUpdate()
                ->findOrFail($pagoId);

            if (
                $pago->estado !== ReservaPago::ESTADO_COMPROBANTE_RECIBIDO
                || $reserva->estado !== Reserva::ESTADO_PENDIENTE_PAGO
            ) {
                throw ValidationException::withMessages([
                    'pago' => 'El comprobante ya fue procesado o no está disponible.',
                ]);
            }

            $pago->update([
                'estado' => ReservaPago::ESTADO_RECHAZADO,
                'revisado_por' => auth()->id(),
                'rechazado_en' => now(),
                'observacion_rechazo' => trim($this->motivosComprobante[$pagoId]),
            ]);
        });

        unset($this->motivosComprobante[$pagoId]);
        $this->resetValidation($campoMotivo);
    }

    public function aceptarReserva(int $reservaId): void
    {
        DB::transaction(function () use ($reservaId): void {
            $reserva = $this->reservaDelLaboratorio($reservaId);

            if (
                $reserva->estado !== Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO
                || ! $reserva->pagos()->where('estado', ReservaPago::ESTADO_VERIFICADO)->exists()
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se puede confirmar una reserva con el pago verificado.',
                ]);
            }

            $reserva->update([
                'estado' => Reserva::ESTADO_ACEPTADA,
                'respuesta_laboratorio_en' => now(),
                'observacion_laboratorio' => null,
            ]);
        });
    }

    public function rechazarReserva(int $reservaId): void
    {
        $campoMotivo = "motivosRechazoReserva.{$reservaId}";
        $this->validate([$campoMotivo => ['required', 'string', 'min:4', 'max:1000']]);

        DB::transaction(function () use ($reservaId): void {
            $reserva = $this->reservaDelLaboratorio($reservaId);

            if (
                $reserva->estado !== Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO
                || ! $reserva->pagos()->where('estado', ReservaPago::ESTADO_VERIFICADO)->exists()
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se puede rechazar una reserva con el pago verificado.',
                ]);
            }

            $reserva->update([
                'estado' => Reserva::ESTADO_RECHAZADA,
                'respuesta_laboratorio_en' => now(),
                'observacion_laboratorio' => trim($this->motivosRechazoReserva[$reservaId]),
            ]);
            $reserva->pagos()->where('estado', ReservaPago::ESTADO_VERIFICADO)
                ->update(['estado' => ReservaPago::ESTADO_REEMBOLSO_PENDIENTE]);
        });

        unset($this->motivosRechazoReserva[$reservaId]);
        $this->resetValidation($campoMotivo);
    }

    public function marcarRealizada(int $reservaId): void
    {
        DB::transaction(function () use ($reservaId): void {
            $reserva = $this->reservaDelLaboratorio($reservaId);

            if ($reserva->estado !== Reserva::ESTADO_ACEPTADA || $reserva->prueba_realizada_en !== null) {
                throw ValidationException::withMessages([
                    'reserva' => 'Solo se puede completar una reserva aceptada y aún no realizada.',
                ]);
            }

            $fechaHora = $reserva->fecha_preferida->format('Y-m-d').' '.$reserva->hora_preferida;
            if (now()->lt($fechaHora)) {
                throw ValidationException::withMessages([
                    'reserva' => 'No se puede marcar como realizada antes de la cita propuesta.',
                ]);
            }

            $reserva->update([
                'estado' => Reserva::ESTADO_COMPLETADA,
                'prueba_realizada_en' => now(),
            ]);
        });
    }

    public function registrarReembolso(int $pagoId): void
    {
        $campoReferencia = "referenciasReembolso.{$pagoId}";
        $this->validate([$campoReferencia => ['required', 'string', 'max:100']]);

        $pago = DB::transaction(function () use ($pagoId): ReservaPago {
            $pago = ReservaPago::query()
                ->where('laboratorio_id', auth()->user()->laboratorio->id)
                ->lockForUpdate()
                ->findOrFail($pagoId);

            if ($pago->estado !== ReservaPago::ESTADO_REEMBOLSO_PENDIENTE) {
                throw ValidationException::withMessages([
                    $campoReferencia => 'Este pago no tiene un reembolso pendiente.',
                ]);
            }

            $pago->update([
                'estado' => ReservaPago::ESTADO_REEMBOLSADO,
                'referencia_reembolso' => trim($this->referenciasReembolso[$pagoId]),
                'reembolsado_en' => now(),
                'revisado_por' => auth()->id(),
            ]);

            return $pago;
        });

        $pago->loadMissing(['reserva.comprador', 'reserva.laboratorio']);
        Mail::to($pago->reserva->comprador->email, $pago->reserva->comprador->name)
            ->send(new ReembolsoRegistrado($pago));

        unset($this->referenciasReembolso[$pagoId]);
        $this->resetValidation($campoReferencia);
    }

    public function cancelarReserva(int $reservaId): void
    {
        $campoMotivo = "motivosCancelacion.{$reservaId}";
        $this->validate([$campoMotivo => ['nullable', 'string', 'max:1000']]);

        $reserva = DB::transaction(function () use ($reservaId): Reserva {
            $reserva = $this->reservaDelLaboratorio($reservaId);

            if (
                ! in_array($reserva->estado, [
                    Reserva::ESTADO_PENDIENTE_PAGO,
                    Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                    Reserva::ESTADO_ACEPTADA,
                ], true)
                || $reserva->prueba_realizada_en !== null
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Esta reserva ya no puede cancelarse.',
                ]);
            }

            $reserva->pagos()
                ->whereIn('estado', [ReservaPago::ESTADO_COMPROBANTE_RECIBIDO, ReservaPago::ESTADO_VERIFICADO])
                ->update(['estado' => ReservaPago::ESTADO_REEMBOLSO_PENDIENTE]);
            $reserva->update([
                'estado' => Reserva::ESTADO_CANCELADA,
                'observacion_laboratorio' => trim($this->motivosCancelacion[$reservaId] ?? '') ?: null,
            ]);

            return $reserva;
        });

        $reserva->loadMissing(['comprador', 'laboratorio']);
        Mail::to($reserva->comprador->email, $reserva->comprador->name)
            ->send(new ReservaCancelada($reserva));

        unset($this->motivosCancelacion[$reservaId]);
        $this->resetValidation($campoMotivo);
    }

    public function render(): View
    {
        $reservas = Reserva::query()
            ->where('laboratorio_id', auth()->user()->laboratorio->id)
            ->with(['comprador', 'items', 'pagos.metodoPagoLaboratorio'])
            ->latest()
            ->paginate(12);

        return view('livewire.laboratorio.gestion-reservas', compact('reservas'));
    }

    private function reservaDelLaboratorio(int $reservaId): Reserva
    {
        return Reserva::query()
            ->where('laboratorio_id', auth()->user()->laboratorio->id)
            ->lockForUpdate()
            ->findOrFail($reservaId);
    }
}
