<?php

use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\CirculacionController;
use App\Http\Controllers\Api\CuentaController;
use App\Http\Controllers\Api\PrestamoController;
use App\Http\Controllers\Api\RegistroController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\SesionController;
use App\Http\Controllers\Api\SolicitudRenovacionController;
use App\Support\Permiso;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API — prefijo /api/v1
|--------------------------------------------------------------------------
|
| La consumen la aplicación Flutter y la interfaz web, con el mismo ingreso por token
| y los mismos permisos por rol.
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
// PROTEGIDOS — con token, de cualquier rol
// ====================================
// Cada grupo pide un permiso (App\Support\Permiso); el Gate se evalúa en cada pedido con
// el rol que el usuario tiene en ese momento. Sin permiso, la API responde 403.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('sesiones/actual', [SesionController::class, 'show'])->name('api.sesiones.show');
    Route::delete('sesiones/actual', [SesionController::class, 'destroy'])->name('api.sesiones.destroy');

    // Circulación: qué ejemplares hay y cuándo vuelve el próximo.
    Route::middleware('can:'.Permiso::CIRCULACION_CONSULTAR)->group(function () {
        Route::get('catalogo/libros/{libro}/circulacion', [CirculacionController::class, 'show'])
            ->whereNumber('libro')->name('api.circulacion.show');
        Route::get('catalogo/circulacion', [CirculacionController::class, 'index'])->name('api.circulacion.index');
    });
});

// ====================================
// PROTEGIDOS — cuenta propia del socio
// ====================================
// Préstamos, reservas y solicitudes pasan a ser recursos compartidos con el personal en
// el hito siguiente; por ahora responden sólo al socio, sobre sus propios datos.
Route::middleware(['auth:sanctum', 'can:'.Permiso::CUENTA_PROPIA])->group(function () {
    Route::get('cuenta', [CuentaController::class, 'show'])->name('api.cuenta.show');

    // Préstamos y solicitudes de renovación del socio.
    Route::prefix('prestamos')->name('api.prestamos.')->controller(PrestamoController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{prestamo}', 'show')->whereNumber('prestamo')->name('show');
            Route::post('{prestamo}/solicitudes-renovacion', 'solicitarRenovacion')
                ->whereNumber('prestamo')->name('solicitar-renovacion');
        });
    Route::get('solicitudes-renovacion', [SolicitudRenovacionController::class, 'index'])
        ->name('api.solicitudes.index');

    // Reservas del socio.
    Route::prefix('reservas')->name('api.reservas.')->controller(ReservaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{reserva}', 'show')->whereNumber('reserva')->name('show');
            Route::post('{reserva}/cancelacion', 'cancelar')->whereNumber('reserva')->name('cancelar');
        });
});
