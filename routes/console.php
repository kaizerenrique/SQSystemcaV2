<?php

use App\Console\Commands\ConsultarValorbcv;
use App\Console\Commands\ExpirarCotizaciones;
use App\Console\Commands\LimpiarReportesVencidos;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Consultar el valor del dolar segun el BCV
Schedule::command(ConsultarValorbcv::class)->everyThirtyMinutes();
Schedule::command(LimpiarReportesVencidos::class)->dailyAt('02:00')->withoutOverlapping();
Schedule::command(ExpirarCotizaciones::class)->everyTenMinutes()->withoutOverlapping();
