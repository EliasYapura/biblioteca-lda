<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prestamos', function (Blueprint $table) {
            $table->increments('id_prestamo');
            $table->unsignedInteger('id_socio');
            $table->unsignedInteger('id_ejemplar');
            $table->enum('tipo', ['normal', 'sala'])->nullable()->default('normal');
            $table->dateTime('fecha_retiro');
            $table->dateTime('fecha_vencimiento');
            $table->dateTime('fecha_devolucion')->nullable();
            $table->text('observacion_devolucion')->nullable();
            $table->boolean('renovado')->nullable()->default(false);
            $table->enum('estado', ['activo', 'devuelto', 'vencido'])->nullable()->default('activo');
            // El esquema original no define FK sobre id_reserva: se preserva igual.
            $table->unsignedInteger('id_reserva')->nullable();
            $table->dateTime('fecha_creacion')->nullable()->useCurrent();

            $table->index('id_socio');
            $table->index('id_ejemplar');
            $table->index('estado');
            $table->index('fecha_vencimiento');
            $table->index('fecha_retiro');

            $table->foreign('id_socio')->references('id_socio')->on('socios')->cascadeOnDelete();
            $table->foreign('id_ejemplar')->references('id_ejemplar')->on('ejemplares')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestamos');
    }
};
