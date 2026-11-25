<?php

namespace App\Livewire\Reservas;

use App\Mail\ReservaCancelada;
use App\Models\MetodoPagoLaboratorio;
use App\Models\Reserva;
use App\Models\ReservaPago;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;

class MisReservas extends Component
{
    use WithFileUploads;

    public int $metodoPagoId = 0;

    public string $referencia = '';

    public $comprobante;

    public function enviarComprobante(int $reservaId): void
    {
        $this->validate([
            'metodoPagoId' => ['required', 'integer', 'min:1'],
            'referencia' => ['required', 'string', 'max:100'],
            'comprobante' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $comprobantePath = null;
        $cotizacionExpirada = false;

        try {
            DB::transaction(function () use ($reservaId, &$comprobantePath, &$cotizacionExpirada): void {
                $reserva = Reserva::query()
                    ->where('user_id', auth()->id())
                    ->lockForUpdate()
                    ->findOrFail($reservaId);

                if ($reserva->estado !== Reserva::ESTADO_PENDIENTE_PAGO) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'Esta reserva ya no admite comprobantes.',
                    ]);
                }

                if (now()->greaterThanOrEqualTo($reserva->cotizacion_expira_en)) {
                    $reserva->update(['estado' => Reserva::ESTADO_EXPIRADA]);
                    $cotizacionExpirada = true;

                    return;
                }

                if ($reserva->pagos()->whereIn('estado', [
                    ReservaPago::ESTADO_COMPROBANTE_RECIBIDO,
                    ReservaPago::ESTADO_VERIFICADO,
                    ReservaPago::ESTADO_REEMBOLSO_PENDIENTE,
                    ReservaPago::ESTADO_REEMBOLSADO,
                ])->exists()) {
                    throw ValidationException::withMessages([
                        'comprobante' => 'Ya existe un pago en revisión para esta reserva.',
                    ]);
                }

                $metodo = MetodoPagoLaboratorio::query()
                    ->where('laboratorio_id', $reserva->laboratorio_id)
                    ->where('activo', true)
                    ->findOrFail($this->metodoPagoId);
                $metodo->loadMissing('banco');

                $comprobantePath = $this->comprobante->store('reservas/'.$reserva->id.'/comprobantes', 'local');
                if (! is_string($comprobantePath) || $comprobantePath === '') {
                    $comprobantePath = null;
                    throw new RuntimeException('No se pudo guardar el archivo del comprobante.');
                }

                $reserva->pagos()->create([
                    'laboratorio_id' => $reserva->laboratorio_id,
                    'metodo_pago_laboratorio_id' => $metodo->id,
                    'revisado_por' => null,
                    'metodo' => $metodo->metodo,
                    'destino_snapshot' => $metodo->only([
                        'titular',
                        'tipo_identificacion',
                        'identificacion',
                        'codigo_banco',
                        'numero_cuenta',
                        'telefono',
                    ]) + ['banco_nombre' => $metodo->banco?->nombre],
                    'monto_bs' => $reserva->total_bs,
                    'estado' => ReservaPago::ESTADO_COMPROBANTE_RECIBIDO,
                    'referencia' => trim($this->referencia),
                    'comprobante_path' => $comprobantePath,
                    'comprobante_enviado_en' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            if ($comprobantePath !== null) {
                Storage::disk('local')->delete($comprobantePath);
            }

            throw $exception;
        }

        if ($cotizacionExpirada) {
            throw ValidationException::withMessages([
                'comprobante' => 'La cotización venció. Debes crear una nueva reserva con la tasa vigente.',
            ]);
        }

        $this->reset(['metodoPagoId', 'referencia', 'comprobante']);
        session()->flash('message', 'Comprobante enviado. El laboratorio revisará el pago.');
    }

    public function cancelar(int $reservaId): void
    {
        $reserva = DB::transaction(function () use ($reservaId): Reserva {
            $reserva = Reserva::query()
                ->where('user_id', auth()->id())
                ->lockForUpdate()
                ->findOrFail($reservaId);

            if (
                $reserva->prueba_realizada_en !== null
                || ! in_array($reserva->estado, [
                    Reserva::ESTADO_PENDIENTE_PAGO,
                    Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                    Reserva::ESTADO_ACEPTADA,
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'reserva' => 'Esta reserva ya no puede cancelarse.',
                ]);
            }

            $reserva->pagos()
                ->whereIn('estado', [ReservaPago::ESTADO_COMPROBANTE_RECIBIDO, ReservaPago::ESTADO_VERIFICADO])
                ->update(['estado' => ReservaPago::ESTADO_REEMBOLSO_PENDIENTE]);

            $reserva->update(['estado' => Reserva::ESTADO_CANCELADA]);

            return $reserva;
        });

        $reserva->loadMissing(['comprador', 'laboratorio']);
        Mail::to($reserva->comprador->email, $reserva->comprador->name)
            ->send(new ReservaCancelada($reserva));

        session()->flash('message', 'Reserva cancelada. Si había un pago enviado, el laboratorio registrará el reembolso.');
    }

    public function render(): View
    {
        $reservas = Reserva::query()
            ->where('user_id', auth()->id())
            ->whereIn('estado', [
                Reserva::ESTADO_PENDIENTE_PAGO,
                Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                Reserva::ESTADO_ACEPTADA,
            ])
            ->whereNull('prueba_realizada_en')
            ->where(function ($query): void {
                $query->where('estado', '!=', Reserva::ESTADO_PENDIENTE_PAGO)
                    ->orWhere('cotizacion_expira_en', '>', now());
            })
            ->with([
                'laboratorio',
                'items',
                'pagos.metodoPagoLaboratorio',
            ])
            ->latest()
            ->paginate(10);

        $laboratorioIds = $reservas->getCollection()->pluck('laboratorio_id')->unique();
        $metodosPorLaboratorio = MetodoPagoLaboratorio::query()
            ->whereIn('laboratorio_id', $laboratorioIds)
            ->where('activo', true)
            ->with('banco')
            ->get()
            ->groupBy('laboratorio_id');

        return view('livewire.reservas.mis-reservas', compact('reservas', 'metodosPorLaboratorio'));
    }

    private function reservaPropia(int $reservaId): Reserva
    {
        return Reserva::query()
            ->where('user_id', auth()->id())
            ->findOrFail($reservaId);
    }
}
