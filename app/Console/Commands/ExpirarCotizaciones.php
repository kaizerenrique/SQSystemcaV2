<?php

namespace App\Console\Commands;

use App\Models\Reserva;
use App\Models\ReservaPago;
use Illuminate\Console\Command;

class ExpirarCotizaciones extends Command
{
    protected $signature = 'app:expirar-cotizaciones';

    protected $description = 'Marca cotizaciones vencidas que no recibieron comprobante a tiempo';

    public function handle(): int
    {
        $reservasExpiradas = Reserva::query()
            ->where('estado', Reserva::ESTADO_PENDIENTE_PAGO)
            ->where('cotizacion_expira_en', '<=', now())
            ->whereDoesntHave('pagos', fn ($query) => $query->whereIn('estado', [
                ReservaPago::ESTADO_COMPROBANTE_RECIBIDO,
                ReservaPago::ESTADO_VERIFICADO,
            ]))
            ->update(['estado' => Reserva::ESTADO_EXPIRADA]);

        $this->info("Cotizaciones expiradas: {$reservasExpiradas}.");

        return self::SUCCESS;
    }
}
