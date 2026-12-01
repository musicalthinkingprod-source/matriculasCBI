<?php

use App\Http\Controllers\IngresoController;
use App\Http\Controllers\MatriculaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [IngresoController::class, 'formulario'])->name('ingreso');
Route::post('/ingresar', [IngresoController::class, 'ingresar'])->middleware('throttle:10,1')->name('ingresar');
Route::post('/salir', [IngresoController::class, 'salir'])->name('salir');
Route::get('/no-habilitado', [IngresoController::class, 'noHabilitado'])->name('no_habilitado');

Route::middleware('ingreso')->prefix('matricula')->name('matricula.')->controller(MatriculaController::class)->group(function () {
    Route::get('/', 'inicio')->name('inicio');

    Route::get('/historial', 'historial')->name('historial');
    Route::post('/historial', 'guardarHistorial');

    Route::get('/documentos', 'documentos')->name('documentos');
    Route::post('/documentos', 'guardarDocumentos');
    Route::delete('/documentos/{clave}', 'quitarDocumento')->name('documentos.quitar');
    Route::post('/firmante', 'guardarFirmante')->name('firmante');

    Route::get('/resumen', 'resumen')->name('resumen');
    Route::post('/enviar', 'enviar')->name('enviar');

    Route::get('/{paso}', 'paso')->name('paso');
    Route::post('/{paso}', 'guardarPaso');
});
