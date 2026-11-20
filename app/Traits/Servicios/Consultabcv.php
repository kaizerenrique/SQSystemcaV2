<?php

namespace App\Traits\Servicios;

use App\Models\Valorbcv;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

trait Consultabcv
{
    /**
     * Esta función no recibe ningún parámetro
     */
    public function valorbcv(): float|false
    {
        try {
            $response = Http::timeout(15)
                ->withOptions(['verify' => false])
                ->get('https://www.bcv.org.ve/')
                ->throw();

            $text = html_entity_decode(strip_tags($response->body()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = self::limpiarCampo($text);

            if (! preg_match('/USD\s*([0-9]+(?:[,.][0-9]+)?)/iu', $text, $matches)) {
                Log::warning('La página del BCV no contiene una tasa USD válida.');

                return false;
            }

            $valor = (float) str_replace(',', '.', $matches[1]);

            if (! is_finite($valor) || $valor <= 0) {
                Log::warning('La tasa USD recibida del BCV no es válida.');

                return false;
            }

            return $valor;
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return false;
        }
    }

    public static function limpiarCampo(string $valor): string
    {
        return trim(preg_replace('/[\s\p{Z}]+/u', ' ', $valor) ?? '');
    }

    public function consultarelvalordelusd(): bool
    {
        $usdActual = $this->valorbcv();

        if ($usdActual === false) {
            return false;
        }

        $usdActual = round($usdActual, 3);
        $ultimoRegistro = Valorbcv::latest('created_at')->first();

        if (
            $ultimoRegistro === null
            || round((float) $ultimoRegistro->valor, 3) !== $usdActual
        ) {
            Valorbcv::create([
                'valor' => $usdActual,
                'verificado_en' => now(),
            ]);
        } else {
            $ultimoRegistro->update(['verificado_en' => now()]);
        }

        return true;
    }

    public function valordelusd(): ?float
    {
        $registro = Valorbcv::latest('created_at')->first();

        return $registro ? round((float) $registro->valor, 3) : null;
    }
}
