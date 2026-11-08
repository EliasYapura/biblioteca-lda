<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deja registrada también la suspensión, no sólo las sanciones sueltas.
 *
 * Sin esto, en la auditoría se vería la tercera sanción pero no el hecho de que esa
 * sanción suspendió la cuenta ni hasta cuándo, que es justamente lo que el personal
 * necesita poder consultar después.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auditoria_sanciones', function (Blueprint $table) {
            $table->enum('accion', [
                'aplicada',
                'levantada',
                'suspension_aplicada',
                'suspension_cumplida',
            ])->change();
        });
    }

    public function down(): void
    {
        Schema::table('auditoria_sanciones', function (Blueprint $table) {
            $table->enum('accion', ['aplicada', 'levantada'])->change();
        });
    }
};
