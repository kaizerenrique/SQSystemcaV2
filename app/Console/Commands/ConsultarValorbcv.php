<?php

namespace App\Console\Commands;

use App\Traits\Servicios\Consultabcv;
use Illuminate\Console\Command;

class ConsultarValorbcv extends Command
{
    use Consultabcv;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:consultar-valorbcv';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'consultar el valor del dolar segun BCV';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (! $this->consultarelvalordelusd()) {
            $this->error('No se pudo consultar una tasa USD válida del BCV. Revise la conectividad y la respuesta del sitio.');

            return self::FAILURE;
        }

        $this->info('Tasa BCV consultada correctamente: '.$this->valordelusd());

        return self::SUCCESS;
    }
}
