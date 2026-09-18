<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla nueva (Etapa 1): historial de sanciones de socios.
 *
 * Se eligió una tabla propia en lugar de extender "auditoria_bajas" porque
 * esa tabla registra bajas lógicas de registros: su enum tabla_afectada y su
 * semántica no representan un cambio de estado de sanción, y modificarla
 * alteraría el esquema heredado. Ver docs/decisiones.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_sanciones', function (Blueprint $table) {
            $table->increments('id_auditoria_sancion');
            $table->unsignedInteger('id_socio');
            $table->unsignedInteger('id_usuario');
            $table->enum('accion', ['aplicada', 'levantada']);
            $table->text('motivo');
            $table->dateTime('fecha_hora')->useCurrent();

            $table->index('id_socio');
            $table->index('fecha_hora');

            $table->foreign('id_socio')->references('id_socio')->on('socios')->cascadeOnDelete();
            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_sanciones');
    }
};
