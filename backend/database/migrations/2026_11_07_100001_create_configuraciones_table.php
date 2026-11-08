<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parámetros que la administración puede cambiar sin tocar el código.
 *
 * Nace con la duración de la suspensión por sanciones acumuladas. Es una tabla
 * clave-valor a propósito: los parámetros son pocos y de tipos distintos, y una columna
 * por parámetro obligaría a una migración cada vez que se agrega uno.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->increments('id_configuracion');
            $table->string('clave', 60)->unique();
            $table->string('valor', 255);
            $table->string('descripcion', 255);
            $table->dateTime('fecha_actualizacion')->nullable()->useCurrent();
            $table->unsignedInteger('id_usuario')->nullable();

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones');
    }
};
