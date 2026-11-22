<?php

use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\CirculacionController;
use App\Http\Controllers\Api\ConfiguracionController;
use App\Http\Controllers\Api\CuentaController;
use App\Http\Controllers\Api\EjemplarController;
use App\Http\Controllers\Api\LibroController;
use App\Http\Controllers\Api\PanelController;
use App\Http\Controllers\Api\PrestamoController;
use App\Http\Controllers\Api\RegistroController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\SesionController;
use App\Http\Controllers\Api\SocioController;
use App\Http\Controllers\Api\SolicitudRenovacionController;
use App\Http\Controllers\Api\UsuarioController;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\SolicitudRenovacion;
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

    Route::prefix('cuenta')->name('api.cuenta.')->controller(CuentaController::class)
        ->middleware('can:'.Permiso::CUENTA_PROPIA)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::put('password', 'password')->name('password');
            Route::get('dni/{lado}', 'dni')->whereIn('lado', Socio::LADOS_DNI)->name('dni');
        });

    Route::get('panel', PanelController::class)
        ->middleware('can:'.Permiso::PANEL_CONSULTAR)->name('api.panel');

    // ------------------------------------
    // Usuarios y configuración — administrador
    // ------------------------------------
    Route::prefix('usuarios')->name('api.usuarios.')->controller(UsuarioController::class)
        ->middleware('can:'.Permiso::USUARIOS_GESTIONAR)->whereNumber('usuario')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{usuario}', 'show')->name('show');
            Route::patch('{usuario}', 'update')->name('update');
            Route::delete('{usuario}', 'destroy')->name('destroy');
            Route::post('{usuario}/reactivacion', 'reactivacion')->name('reactivacion');
            Route::put('{usuario}/password', 'password')->name('password');
        });

    Route::prefix('configuracion')->name('api.configuracion.')->controller(ConfiguracionController::class)
        ->middleware('can:'.Permiso::CONFIGURACION_GESTIONAR)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::patch('/', 'update')->name('update');
        });

    // ------------------------------------
    // Socios y sanciones — personal
    // ------------------------------------
    Route::prefix('socios')->name('api.socios.')->controller(SocioController::class)
        ->middleware('can:'.Permiso::SOCIOS_GESTIONAR)->whereNumber('socio')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{socio}', 'show')->name('show');
            Route::patch('{socio}', 'update')->name('update');
            Route::delete('{socio}', 'destroy')->name('destroy');
            Route::post('{socio}/dni', 'imagenes')->name('dni.store');
            Route::get('{socio}/dni/{lado}', 'imagen')->whereIn('lado', Socio::LADOS_DNI)->name('dni.show');
            Route::delete('{socio}/sancion', 'levantarSancion')->name('sancion.destroy');
        });

    // ------------------------------------
    // Libros y ejemplares — personal
    // ------------------------------------
    Route::middleware('can:'.Permiso::LIBROS_GESTIONAR)->whereNumber(['libro', 'ejemplar'])
        ->group(function () {
            Route::prefix('libros')->name('api.libros.')->controller(LibroController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::get('{libro}', 'show')->name('show');
                    Route::patch('{libro}', 'update')->name('update');
                    Route::delete('{libro}', 'destroy')->name('destroy');
                    Route::post('{libro}/portada', 'portada')->name('portada.store');
                    Route::delete('{libro}/portada', 'quitarPortada')->name('portada.destroy');
                });

            Route::controller(EjemplarController::class)->name('api.ejemplares.')->group(function () {
                Route::get('libros/{libro}/ejemplares', 'index')->name('index');
                Route::post('libros/{libro}/ejemplares', 'store')->name('store');
                Route::patch('ejemplares/{ejemplar}', 'update')->name('update');
                Route::delete('ejemplares/{ejemplar}', 'destroy')->name('destroy');
            });
        });

    // ------------------------------------
    // Recursos compartidos por el personal y el socio
    // ------------------------------------
    // Cada ruta pide la política del recurso (PrestamoPolicy, ReservaPolicy,
    // SolicitudRenovacionPolicy): el personal accede a todo; el socio, a lo suyo. Un
    // recurso ajeno le responde 404 al socio, como si no existiera.

    Route::prefix('prestamos')->name('api.prestamos.')->controller(PrestamoController::class)
        ->group(function () {
            Route::get('/', 'index')->can('viewAny', Prestamo::class)->name('index');
            Route::post('/', 'store')->can('gestionar', Prestamo::class)->name('store');
            Route::get('{prestamo}', 'show')->whereNumber('prestamo')->can('view', 'prestamo')->name('show');
            Route::post('{prestamo}/devolucion', 'devolucion')->whereNumber('prestamo')
                ->can('gestionar', Prestamo::class)->name('devolucion');
            Route::post('{prestamo}/renovacion', 'renovacion')->whereNumber('prestamo')
                ->can('gestionar', Prestamo::class)->name('renovacion');
            Route::post('{prestamo}/solicitudes-renovacion', 'solicitarRenovacion')->whereNumber('prestamo')
                ->can('solicitarRenovacion', 'prestamo')->name('solicitar-renovacion');
        });

    Route::prefix('solicitudes-renovacion')->name('api.solicitudes.')->controller(SolicitudRenovacionController::class)
        ->group(function () {
            Route::get('/', 'index')->can('viewAny', SolicitudRenovacion::class)->name('index');
            Route::post('{solicitud}/aprobacion', 'aprobacion')->whereNumber('solicitud')
                ->can('resolver', SolicitudRenovacion::class)->name('aprobar');
            Route::post('{solicitud}/rechazo', 'rechazo')->whereNumber('solicitud')
                ->can('resolver', SolicitudRenovacion::class)->name('rechazar');
        });

    Route::prefix('reservas')->name('api.reservas.')->controller(ReservaController::class)
        ->group(function () {
            Route::get('/', 'index')->can('viewAny', Reserva::class)->name('index');
            Route::post('/', 'store')->can('create', Reserva::class)->name('store');
            Route::get('{reserva}', 'show')->whereNumber('reserva')->can('view', 'reserva')->name('show');
            Route::post('{reserva}/cancelacion', 'cancelacion')->whereNumber('reserva')
                ->can('cancelar', 'reserva')->name('cancelar');
            Route::post('{reserva}/ejecucion', 'ejecucion')->whereNumber('reserva')
                ->can('ejecutar', Reserva::class)->name('ejecutar');
        });
});
