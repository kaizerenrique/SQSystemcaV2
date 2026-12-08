<?php

use App\Http\Controllers\API\ApiController;
use App\Http\Controllers\API\LaboratorioPruebaApiController;
use App\Http\Middleware\RecordApiUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

// Route::get('/user', function (Request $request) {
//    return $request->user();
// })->middleware('auth:sanctum');

Route::middleware(RecordApiUsage::class)->group(function (): void {
    Route::get('/bcv', [ApiController::class, 'bcv_valor'])->middleware('auth:sanctum');
    Route::get('/generadorDeEnlaces', [ApiController::class, 'generadorDeEnlaces'])->middleware('auth:sanctum');
    Route::post('/subir-documento', [ApiController::class, 'doc'])->middleware('auth:sanctum');
    Route::get('/usuario/{cedula}', [ApiController::class, 'cedulaInfo']);
    Route::post('/infouser', [ApiController::class, 'infouser'])->middleware('auth:sanctum');
    Route::get('/generar-identificador-menor', [ApiController::class, 'generarTokenMenorSinCedula'])->middleware('auth:sanctum');
    Route::post('/registrar-perfil', [ApiController::class, 'registrarperfil'])->middleware('auth:sanctum');

    Route::prefix('/laboratorio/pruebas')->middleware('auth:sanctum')->group(function (): void {
        Route::get('/', [LaboratorioPruebaApiController::class, 'index'])->middleware(CheckAbilities::class.':read');
        Route::post('/', [LaboratorioPruebaApiController::class, 'store'])->middleware(CheckAbilities::class.':create');
        Route::get('/{codigo_alterno}', [LaboratorioPruebaApiController::class, 'show'])->middleware(CheckAbilities::class.':read');
        Route::patch('/{codigo_alterno}', [LaboratorioPruebaApiController::class, 'update'])->middleware(CheckAbilities::class.':update');
        Route::delete('/{codigo_alterno}', [LaboratorioPruebaApiController::class, 'deactivate'])->middleware(CheckAbilities::class.':update');
        Route::patch('/{codigo_alterno}/activar', [LaboratorioPruebaApiController::class, 'activate'])->middleware(CheckAbilities::class.':update');
    });
});
