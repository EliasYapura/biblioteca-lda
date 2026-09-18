<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ejemplares', function (Blueprint $table) {
            $table->increments('id_ejemplar');
            $table->unsignedInteger('id_libro');
            $table->string('codigo_ejemplar', 50)->unique();
            $table->text('observacion')->nullable();
            $table->enum('estado', ['disponible', 'prestado', 'reservado', 'en_sala', 'baja'])
                ->nullable()->default('disponible');
            $table->boolean('activo')->nullable()->default(true);
            $table->dateTime('fecha_alta')->nullable()->useCurrent();

            $table->index('id_libro');
            $table->index('estado');
            $table->index('activo');

            $table->foreign('id_libro')->references('id_libro')->on('libros')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ejemplares');
    }
};
