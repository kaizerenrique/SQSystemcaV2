<?php

namespace App\Services\Reservas;

use App\Models\Valorbcv;
use Illuminate\Validation\ValidationException;
use OverflowException;

class TasaBcvService
{
    public function obtenerTasaVigente(): Valorbcv
    {
        $registro = Valorbcv::query()
            ->whereNotNull('verificado_en')
            ->latest('verificado_en')
            ->first();

        if (
            $registro === null
            || $registro->verificado_en->isFuture()
            || $registro->verificado_en->lt(now()->subHours(12))
        ) {
            throw ValidationException::withMessages([
                'cotizacion' => 'No hay una tasa BCV verificada en las últimas 12 horas. Intenta nuevamente más tarde.',
            ]);
        }

        return $registro;
    }

    /**
     * @return array{total_usd: string, tasa_bcv: string, total_bs: string, tasa_observada_en: \Illuminate\Support\Carbon, cotizacion_aceptada_en: \Illuminate\Support\Carbon, cotizacion_expira_en: \Illuminate\Support\Carbon}
     */
    public function cotizar(int $totalUsdCentimos): array
    {
        if ($totalUsdCentimos < 1) {
            throw ValidationException::withMessages([
                'carrito' => 'El carrito debe tener un monto mayor que cero.',
            ]);
        }

        $registro = $this->obtenerTasaVigente();
        $tasaMilimesimas = $this->aEscala((string) $registro->valor, 3);

        if ($tasaMilimesimas < 1) {
            throw ValidationException::withMessages([
                'cotizacion' => 'La última tasa BCV verificada no es válida para cotizar.',
            ]);
        }

        if ($totalUsdCentimos > intdiv(PHP_INT_MAX - 500, $tasaMilimesimas)) {
            throw new OverflowException('El monto de la cotización excede el máximo permitido.');
        }

        $totalBsCentimos = intdiv(($totalUsdCentimos * $tasaMilimesimas) + 500, 1000);
        $aceptadaEn = now();

        return [
            'total_usd' => $this->desdeEscala($totalUsdCentimos, 2),
            'tasa_bcv' => $this->desdeEscala($tasaMilimesimas * 1000, 6),
            'total_bs' => $this->desdeEscala($totalBsCentimos, 2),
            'tasa_observada_en' => $registro->verificado_en,
            'cotizacion_aceptada_en' => $aceptadaEn,
            'cotizacion_expira_en' => $aceptadaEn->copy()->addHours(6),
        ];
    }

    public function aCentimos(string $montoUsd): int
    {
        return $this->aEscala($montoUsd, 2);
    }

    private function aEscala(string $valor, int $decimales): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,'.$decimales.'})?$/', $valor)) {
            throw new OverflowException('El valor decimal no tiene un formato válido.');
        }

        [$entero, $fraccion] = array_pad(explode('.', $valor, 2), 2, '');
        $factor = 10 ** $decimales;
        $entero = ltrim($entero, '0') ?: '0';

        if (strlen($entero) > 15) {
            throw new OverflowException('El valor decimal excede el máximo permitido.');
        }

        return ((int) $entero * $factor) + (int) str_pad($fraccion, $decimales, '0');
    }

    private function desdeEscala(int $valor, int $decimales): string
    {
        $factor = 10 ** $decimales;

        return intdiv($valor, $factor).'.'.str_pad((string) ($valor % $factor), $decimales, '0', STR_PAD_LEFT);
    }
}
