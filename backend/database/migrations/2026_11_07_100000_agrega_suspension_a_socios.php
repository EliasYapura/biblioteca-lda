<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sanciones acumulativas con suspensión temporal.
 *
 * Hasta acá `sancionado` era un booleano y la sanción duraba hasta que alguien la
 * levantaba a mano. Ahora las sanciones se cuentan y, al llegar al tope, el socio queda
 * suspendido por un plazo que define la administración.
 *
 * `sancionado` se conserva: sigue indicando que el socio tiene al menos una sanción
 * vigente, que es lo que consultan las reglas de préstamo y reserva.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('socios', function (Blueprint $table) {
            $table->unsignedTinyInteger('sanciones_acumuladas')
                ->default(0)
                ->after('sancionado');

            // Null cuando el socio no está suspendido. Al cumplirse la fecha, la
            // suspensión deja de tener efecto y el contador vuelve a cero.
            $table->dateTime('suspendido_hasta')
                ->nullable()
                ->after('sanciones_acumuladas');

            $table->index('suspendido_hasta');
        });
    }

    public function down(): void
    {
        Schema::table('socios', function (Blueprint $table) {
            $table->dropIndex(['suspendido_hasta']);
            $table->dropColumn(['sanciones_acumuladas', 'suspendido_hasta']);
        });
    }
};
