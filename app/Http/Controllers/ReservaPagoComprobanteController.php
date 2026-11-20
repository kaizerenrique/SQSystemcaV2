<?php

namespace App\Http\Controllers;

use App\Models\ReservaPago;
use Illuminate\Support\Facades\Storage;

class ReservaPagoComprobanteController extends Controller
{
    public function __invoke(ReservaPago $pago)
    {
        $usuario = auth()->user();
        $esCliente = (int) $pago->reserva->user_id === (int) $usuario->id;
        $esLaboratorio = (int) ($usuario->laboratorio?->id ?? 0) === (int) $pago->laboratorio_id;

        abort_unless($esCliente || $esLaboratorio, 403);
        abort_unless($pago->comprobante_path && Storage::disk('local')->exists($pago->comprobante_path), 404);

        return Storage::disk('local')->download($pago->comprobante_path);
    }
}
