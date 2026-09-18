<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_bajas', function (Blueprint $table) {
            $table->increments('id_auditoria');
            $table->enum('tabla_afectada', ['socios', 'libros', 'ejemplares']);
            $table->integer('id_registro');
            $table->dateTime('fecha_hora')->nullable()->useCurrent();
            $table->unsignedInteger('id_usuario');
            $table->text('motivo');

            $table->index('id_usuario');
            $table->index('tabla_afectada');
            $table->index('id_registro');
            $table->index('fecha_hora');

            $table->foreign('id_usuario')->references('id_usuario')->on('usuarios')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_bajas');
    }
};
