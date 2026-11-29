<?php

namespace App\Livewire\Laboratorio;

use App\Mail\ReembolsoRegistrado;
use App\Mail\ReservaCancelada;
use App\Mail\ResultadoDisponible;
use App\Models\Reserva;
use App\Models\ReservaPago;
use App\Services\Reservas\CumplimientoReserva;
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

    public bool $mostrarDetalle = false;

    public ?int $reservaDetalleId = null;

    public string $motivoInasistencia = '';

    public string $filtro = 'todas';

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

    public function abrirDetalle(int $reservaId): void
    {
        $this->reservaDelLaboratorio($reservaId);

        $this->reservaDetalleId = $reservaId;
        $this->mostrarDetalle = true;
        $this->motivoInasistencia = '';
        $this->resetValidation();
    }

    public function cerrarDetalle(): void
    {
        $this->mostrarDetalle = false;
        $this->reservaDetalleId = null;
        $this->motivoInasistencia = '';
        $this->resetValidation();
    }

    public function confirmarAsistencia(int $reservaId, CumplimientoReserva $cumplimiento): void
    {
        $reserva = $this->reservaDelLaboratorio($reservaId);

        $cumplimiento->confirmarAsistencia($reserva, auth()->user());

        session()->flash('message', 'Asistencia confirmada. La reserva quedó en proceso.');
    }

    public function marcarInasistencia(CumplimientoReserva $cumplimiento): void
    {
        $this->validate([
            'motivoInasistencia' => ['required', 'string', 'min:4', 'max:1000'],
        ]);

        $cumplimiento->marcarNoAsistio(
            $this->reservaDelLaboratorio($this->reservaDetalleId),
            $this->motivoInasistencia
        );

        $this->motivoInasistencia = '';
        session()->flash('message', 'Inasistencia registrada.');
    }

    public function notificarResultado(int $reservaId, CumplimientoReserva $cumplimiento): void
    {
        $reserva = $this->reservaDelLaboratorio($reservaId);

        $cumplimiento->entregarResultado($reserva);

        $reserva->loadMissing(['comprador', 'laboratorio', 'resultadoHistorial']);

        Mail::to($reserva->comprador->email, $reserva->comprador->name)
            ->send(new ResultadoDisponible($reserva));

        session()->flash('message', 'Paciente notificado. La reserva quedó completada.');
    }

    public function updatedFiltro(): void
    {
        $this->resetPage();
    }

    public function badgeReserva(string $estado): array
    {
        return match ($estado) {
            Reserva::ESTADO_PENDIENTE_PAGO => ['label' => 'Pendiente de pago', 'class' => 'bg-warning-100 text-warning-800'],
            Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO => ['label' => 'Pendiente de revisión del laboratorio', 'class' => 'bg-info-100 text-info-700'],
            Reserva::ESTADO_ACEPTADA => ['label' => 'Confirmada', 'class' => 'bg-success-100 text-success-800'],
            Reserva::ESTADO_RECHAZADA => ['label' => 'Rechazada', 'class' => 'bg-danger-100 text-danger-800'],
            Reserva::ESTADO_CANCELADA => ['label' => 'Cancelada', 'class' => 'bg-slate-100 text-slate-700'],
            Reserva::ESTADO_EXPIRADA => ['label' => 'Expirada', 'class' => 'bg-slate-100 text-slate-700'],
            Reserva::ESTADO_COMPLETADA => ['label' => 'Completada', 'class' => 'bg-success-100 text-success-800'],
            default => ['label' => ucfirst(str_replace('_', ' ', $estado)), 'class' => 'bg-slate-100 text-slate-700'],
        };
    }

    public function badgeCumplimiento(string $estado): array
    {
        return match ($estado) {
            Reserva::CUMPLIMIENTO_PROGRAMADA => ['label' => 'Programada', 'class' => 'bg-brand-50 text-brand-700'],
            Reserva::CUMPLIMIENTO_EN_PROCESO => ['label' => 'En proceso', 'class' => 'bg-warning-100 text-warning-800'],
            Reserva::CUMPLIMIENTO_RESULTADO_LISTO => ['label' => 'Resultado listo', 'class' => 'bg-info-100 text-info-700'],
            Reserva::CUMPLIMIENTO_COMPLETADA => ['label' => 'Completada', 'class' => 'bg-success-100 text-success-800'],
            Reserva::CUMPLIMIENTO_NO_ASISTIO => ['label' => 'No asistió', 'class' => 'bg-danger-100 text-danger-800'],
            Reserva::CUMPLIMIENTO_CANCELADA => ['label' => 'Cancelada', 'class' => 'bg-slate-100 text-slate-700'],
            default => ['label' => 'Pendiente', 'class' => 'bg-slate-100 text-slate-700'],
        };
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
        $laboratorioId = auth()->user()->laboratorio->id;

        $query = Reserva::query()
            ->where('laboratorio_id', $laboratorioId)
            ->with(['comprador', 'items', 'pagos.metodoPagoLaboratorio', 'resultadoHistorial'])
            ->latest();

        if ($this->filtro === 'por_revisar') {
            $query->where(function ($query): void {
                $query->where('estado', Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO)
                    ->orWhereHas('pagos', fn ($pago) => $pago->where('estado', ReservaPago::ESTADO_COMPROBANTE_RECIBIDO));
            });
        } elseif ($this->filtro === 'por_asistencia') {
            $query->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_PROGRAMADA);
        } elseif ($this->filtro === 'esperando_resultado') {
            $query->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_EN_PROCESO);
        } elseif ($this->filtro === 'por_notificar') {
            $query->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_RESULTADO_LISTO);
        } elseif ($this->filtro === 'completadas') {
            $query->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_COMPLETADA);
        } elseif ($this->filtro === 'sin_asistencia') {
            $query->where('estado_cumplimiento', Reserva::CUMPLIMIENTO_NO_ASISTIO);
        }

        $reservas = $query->paginate(10);

        $totalReservas = Reserva::query()->where('laboratorio_id', $laboratorioId)->count();

        $conteos = Reserva::query()
            ->where('laboratorio_id', $laboratorioId)
            ->selectRaw('estado_cumplimiento, count(*) as total')
            ->groupBy('estado_cumplimiento')
            ->pluck('total', 'estado_cumplimiento');

        $porRevisar = Reserva::query()
            ->where('laboratorio_id', $laboratorioId)
            ->where(function ($query): void {
                $query->where('estado', Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO)
                    ->orWhereHas('pagos', fn ($pago) => $pago->where('estado', ReservaPago::ESTADO_COMPROBANTE_RECIBIDO));
            })
            ->count();

        $detalle = $this->reservaDetalleId
            ? Reserva::query()
                ->where('laboratorio_id', $laboratorioId)
                ->with(['comprador', 'items', 'pagos.metodoPagoLaboratorio', 'resultadoHistorial'])
                ->find($this->reservaDetalleId)
            : null;

        return view('livewire.laboratorio.gestion-reservas', compact('reservas', 'conteos', 'porRevisar', 'totalReservas', 'detalle'));
    }

    private function reservaDelLaboratorio(int $reservaId): Reserva
    {
        return Reserva::query()
            ->where('laboratorio_id', auth()->user()->laboratorio->id)
            ->lockForUpdate()
            ->findOrFail($reservaId);
    }
}
