<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservas', function (Blueprint $table) {
            $table->increments('id_reserva');
            $table->unsignedInteger('id_socio');
            $table->unsignedInteger('id_ejemplar');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->dateTime('fecha_retiro')->nullable();
            $table->dateTime('fecha_cancelacion')->nullable();
            $table->text('motivo_cancelacion')->nullable();
            $table->enum('estado', ['pendiente', 'ejecutada', 'cancelada'])->nullable()->default('pendiente');
            $table->dateTime('fecha_creacion')->nullable()->useCurrent();

            $table->index('id_socio');
            $table->index('id_ejemplar');
            $table->index('estado');
            $table->index('fecha_inicio');
            $table->index('fecha_fin');

            $table->foreign('id_socio')->references('id_socio')->on('socios')->cascadeOnDelete();
            $table->foreign('id_ejemplar')->references('id_ejemplar')->on('ejemplares')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
    }
};
