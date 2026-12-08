<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Mail\ResultadoDisponible;
use App\Models\Laboratorio;
use App\Models\Reserva;
use App\Models\ReservaItem;
use App\Services\Reservas\CumplimientoReserva;
use App\Services\Reservas\DecisionReservaLaboratorio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReservasApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'estado' => ['sometimes', Rule::in([
                Reserva::ESTADO_PENDIENTE_PAGO,
                Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                Reserva::ESTADO_ACEPTADA,
                Reserva::ESTADO_RECHAZADA,
                Reserva::ESTADO_CANCELADA,
                Reserva::ESTADO_EXPIRADA,
                Reserva::ESTADO_COMPLETADA,
            ])],
            'estado_cumplimiento' => ['sometimes', Rule::in([
                Reserva::CUMPLIMIENTO_PENDIENTE,
                Reserva::CUMPLIMIENTO_PROGRAMADA,
                Reserva::CUMPLIMIENTO_EN_PROCESO,
                Reserva::CUMPLIMIENTO_RESULTADO_LISTO,
                Reserva::CUMPLIMIENTO_COMPLETADA,
                Reserva::CUMPLIMIENTO_NO_ASISTIO,
                Reserva::CUMPLIMIENTO_CANCELADA,
            ])],
            'actualizada_desde' => ['sometimes', 'date'],
            'por_pagina' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Reserva::query()
            ->where('laboratorio_id', $this->laboratorio($request)->id)
            ->with(['items.prueba', 'resultadoHistorial'])
            ->latest('updated_at')
            ->latest('id');

        if (isset($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        if (isset($filtros['estado_cumplimiento'])) {
            $query->where('estado_cumplimiento', $filtros['estado_cumplimiento']);
        }

        if (isset($filtros['actualizada_desde'])) {
            $query->where('updated_at', '>=', $filtros['actualizada_desde']);
        }

        $reservas = $query->paginate((int) ($filtros['por_pagina'] ?? 50));

        return response()->json([
            'data' => $reservas->getCollection()
                ->map(fn (Reserva $reserva): array => $this->representar($reserva))
                ->values(),
            'meta' => [
                'pagina' => $reservas->currentPage(),
                'por_pagina' => $reservas->perPage(),
                'total' => $reservas->total(),
                'ultima_pagina' => $reservas->lastPage(),
                'siguiente' => $reservas->nextPageUrl(),
                'anterior' => $reservas->previousPageUrl(),
            ],
        ]);
    }

    public function show(Request $request, int $reserva): JsonResponse
    {
        return response()->json([
            'data' => $this->representar($this->buscarReserva($request, $reserva)),
        ]);
    }

    public function decidir(
        Request $request,
        int $reserva,
        DecisionReservaLaboratorio $decisionReserva,
    ): JsonResponse {
        $datos = $request->validate([
            'decision' => ['required', Rule::in(['aceptar', 'rechazar'])],
            'observacion' => ['required_if:decision,rechazar', 'nullable', 'string', 'min:4', 'max:1000'],
        ]);

        $registro = $this->buscarReserva($request, $reserva);

        if ($datos['decision'] === 'aceptar') {
            if ($registro->items->contains(fn (ReservaItem $item): bool => $this->codigoAlterno($item) === null)) {
                throw ValidationException::withMessages([
                    'items' => 'No se puede aceptar desde el software porque una o más pruebas no tienen código alterno asociado.',
                ]);
            }

            $registro = $decisionReserva->aceptar($registro);
        } else {
            $registro = $decisionReserva->rechazar($registro, $datos['observacion']);
        }

        return response()->json([
            'data' => $this->representar($registro->load(['items.prueba', 'resultadoHistorial'])),
        ]);
    }

    public function asistencia(
        Request $request,
        int $reserva,
        CumplimientoReserva $cumplimiento,
    ): JsonResponse {
        $datos = $request->validate([
            'asistio' => ['required', 'boolean'],
            'motivo' => ['required_if:asistio,false', 'nullable', 'string', 'min:4', 'max:1000'],
        ]);

        $registro = $this->buscarReserva($request, $reserva);

        if ($registro->estado !== Reserva::ESTADO_ACEPTADA) {
            throw ValidationException::withMessages([
                'reserva' => 'La asistencia solo se puede registrar para una reserva aceptada.',
            ]);
        }

        if ((bool) $datos['asistio']) {
            $cumplimiento->confirmarAsistencia($registro, $request->user());
        } else {
            $cumplimiento->marcarNoAsistio($registro, $datos['motivo']);
        }

        return response()->json([
            'data' => $this->representar($registro->fresh()->load(['items.prueba', 'resultadoHistorial'])),
        ]);
    }

    public function notificarResultado(
        Request $request,
        int $reserva,
        CumplimientoReserva $cumplimiento,
    ): JsonResponse {
        $registro = $this->buscarReserva($request, $reserva);
        $notificacionNueva = $cumplimiento->entregarResultado($registro);
        $registro = $registro->fresh()->load(['items.prueba', 'resultadoHistorial', 'comprador', 'laboratorio']);

        if ($notificacionNueva) {
            Mail::to($registro->comprador->email, $registro->comprador->name)
                ->send(new ResultadoDisponible($registro));
        }

        return response()->json(['data' => $this->representar($registro)]);
    }

    private function laboratorio(Request $request): Laboratorio
    {
        $laboratorio = $request->user()->laboratorio;
        abort_if($laboratorio === null, 403, 'El usuario autenticado no tiene un laboratorio asociado.');

        return $laboratorio;
    }

    private function buscarReserva(Request $request, int $reservaId): Reserva
    {
        return Reserva::query()
            ->where('laboratorio_id', $this->laboratorio($request)->id)
            ->with(['items.prueba', 'resultadoHistorial'])
            ->findOrFail($reservaId);
    }

    /**
     * @return array<string, mixed>
     */
    private function representar(Reserva $reserva): array
    {
        return [
            'id' => $reserva->id,
            'estado' => $reserva->estado,
            'estado_cumplimiento' => $reserva->estado_cumplimiento,
            'fecha_preferida' => $reserva->fecha_preferida?->toDateString(),
            'hora_preferida' => $reserva->hora_preferida,
            'paciente' => [
                'persona_id' => $reserva->persona_id,
                'nacionalidad' => $reserva->paciente_nacionalidad,
                'cedula' => $reserva->paciente_cedula,
                'nombres' => $reserva->paciente_nombres,
                'apellidos' => $reserva->paciente_apellidos,
                'fecha_nacimiento' => $reserva->fecha_nacimiento_paciente?->toDateString(),
            ],
            'items' => $reserva->items
                ->map(fn (ReservaItem $item): array => [
                    'codigo_alterno' => $this->codigoAlterno($item),
                    'nombre' => $item->nombre_prueba,
                    'cantidad' => $item->cantidad,
                    'precio_unitario_usd' => $item->precio_unitario_usd,
                    'subtotal_usd' => $item->subtotal_usd,
                ])
                ->values(),
            'total_usd' => $reserva->total_usd,
            'total_bs' => $reserva->total_bs,
            'observacion_laboratorio' => $reserva->observacion_laboratorio,
            'resultado' => [
                'subido_en' => $reserva->resultado_subido_en,
                'entregado_en' => $reserva->resultado_entregado_en,
                'url' => $reserva->resultadoHistorial?->url_documento,
            ],
            'actualizada_en' => $reserva->updated_at,
        ];
    }

    private function codigoAlterno(ReservaItem $item): ?string
    {
        $codigo = $item->codigo_alterno ?? $item->prueba?->codigo_alterno;

        return is_string($codigo) && trim($codigo) !== '' ? $codigo : null;
    }
}
