<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Solicitudes de renovación hechas por el socio.
 *
 * La renovación pedida desde la aplicación móvil deja de ser automática: queda
 * pendiente hasta que un operador o un administrador la resuelve. La renovación en sí
 * sigue siendo la misma operación de siempre; lo que se agrega es el trámite previo.
 *
 * El operador conserva la posibilidad de renovar directamente desde el préstamo, sin
 * solicitud de por medio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_renovacion', function (Blueprint $table) {
            $table->increments('id_solicitud');
            $table->unsignedInteger('id_prestamo');
            $table->unsignedInteger('id_socio');
            $table->dateTime('fecha_solicitud')->useCurrent();

            $table->enum('estado', ['pendiente', 'aprobada', 'rechazada'])
                ->default('pendiente');

            // Quién la resolvió y cuándo. Null mientras está pendiente.
            $table->unsignedInteger('id_usuario_resuelve')->nullable();
            $table->dateTime('fecha_resolucion')->nullable();
            $table->text('motivo_resolucion')->nullable();

            $table->index('estado');
            $table->index('id_socio');

            $table->foreign('id_prestamo')
                ->references('id_prestamo')
                ->on('prestamos')
                ->cascadeOnDelete();

            $table->foreign('id_socio')
                ->references('id_socio')
                ->on('socios')
                ->cascadeOnDelete();

            $table->foreign('id_usuario_resuelve')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_renovacion');
    }
};
