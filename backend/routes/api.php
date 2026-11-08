<?php

use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\CirculacionController;
use App\Http\Controllers\Api\CuentaController;
use App\Http\Controllers\Api\RegistroController;
use App\Http\Controllers\Api\SesionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API de la aplicación móvil — prefijo /api/v1
|--------------------------------------------------------------------------
|
| Contrato completo (métodos, parámetros, respuestas y errores): docs/api-contrato.md.
| Toda respuesta es JSON; los errores siguen el formato de App\Support\ErroresApi.
|
*/

// ====================================
// PÚBLICOS
// ====================================
Route::middleware('throttle:api-registro')->group(function () {
    Route::post('registro/verificacion', [RegistroController::class, 'verificar'])->name('api.registro.verificar');
    Route::post('registro', [RegistroController::class, 'store'])->name('api.registro.store');
});

Route::post('sesiones', [SesionController::class, 'store'])
    ->middleware('throttle:api-ingreso')
    ->name('api.sesiones.store');

// Catálogo: se consulta sin cuenta y nunca devuelve información de circulación.
Route::middleware('throttle:api-publico')->prefix('catalogo')->name('api.catalogo.')
    ->controller(CatalogoController::class)->group(function () {
        Route::get('libros', 'index')->name('index');
        Route::get('libros/{libro}', 'show')->whereNumber('libro')->name('show');
        Route::get('libros/{libro}/portada', 'portada')->whereNumber('libro')->name('portada');
        Route::get('disciplinas', 'disciplinas')->name('disciplinas');
        Route::get('editoriales', 'editoriales')->name('editoriales');
    });

// ====================================
// PROTEGIDOS — token de socio
// ====================================
Route::middleware(['auth:sanctum', 'can:usar-app-socio'])->group(function () {
    Route::delete('sesiones/actual', [SesionController::class, 'destroy'])->name('api.sesiones.destroy');

    Route::get('cuenta', [CuentaController::class, 'show'])->name('api.cuenta.show');

    // Circulación: qué ejemplares hay y cuándo vuelve el próximo.
    Route::get('catalogo/libros/{libro}/circulacion', [CirculacionController::class, 'show'])
        ->whereNumber('libro')->name('api.circulacion.show');
    Route::get('catalogo/circulacion', [CirculacionController::class, 'index'])->name('api.circulacion.index');
});
