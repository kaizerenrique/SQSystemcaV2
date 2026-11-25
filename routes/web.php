<?php

use App\Http\Controllers\ConsultaPublicaController;
use App\Http\Controllers\ControladorDocumento;
use App\Http\Controllers\ReservaPagoComprobanteController;
use App\Http\Controllers\SocialiteAuthController;
use App\Models\Laboratorio;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/auth/redirect', [SocialiteAuthController::class, 'redirect'])->name('auth.redirect');
Route::get('/auth/callback', [SocialiteAuthController::class, 'callback'])->name('auth.callback');

Route::get('/consulta', [ConsultaPublicaController::class, 'index'])->name('consulta.index');
Route::post('/consulta', [ConsultaPublicaController::class, 'show'])->name('consulta.show');
Route::get('/documentos/ver/{url_code}', [ConsultaPublicaController::class, 'ver'])->name('consulta.ver');
Route::get('/descargar/{url_code}', [ConsultaPublicaController::class, 'descargar'])->name('consulta.descargar');
Route::view('/catalogo', 'catalogo.index')->name('catalogo.index');
Route::get('/catalogo/{laboratorio}', function (Laboratorio $laboratorio) {
    return view('catalogo.laboratorio', compact('laboratorio'));
})->name('catalogo.laboratorio');

Route::get('/documentos/{codigo}', [ControladorDocumento::class, 'mostrar']);

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/usuarios', function () {
        return view('paginas/administracion/usuarios');
    })->name('usuarios');

    Route::get('/estadisticas', function () {
        abort_unless(auth()->user()?->hasRole('Administrador'), 403);

        return view('paginas.administracion.estadisticas');
    })->name('estadisticas');

    Route::get('/registro_documentos', function () {
        return view('paginas/laboratorio/registrodedocumentos');
    })->name('registro-de-documentos');

    Route::view('/reservas/checkout', 'paginas.reservas.checkout')->name('reservas.checkout');
    Route::view('/reservas/mias', 'paginas.reservas.mis-reservas')->name('reservas.mias');
    Route::get('/reservas/pagos/{pago}/comprobante', ReservaPagoComprobanteController::class)
        ->name('reservas.pagos.comprobante');

    Route::view('/laboratorio/catalogo', 'paginas.laboratorio.catalogo')->name('laboratorio.catalogo');
    Route::view('/laboratorio/configuracion-catalogo', 'paginas.laboratorio.configuracion-catalogo')
        ->name('laboratorio.configuracion-catalogo');
    Route::view('/laboratorio/reservas', 'paginas.laboratorio.reservas')->name('laboratorio.reservas');
});
