<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libros', function (Blueprint $table) {
            $table->increments('id_libro');
            $table->string('titulo', 200);
            $table->string('isbn', 20)->unique();
            $table->string('autor', 150);
            $table->string('edicion', 50);
            $table->string('editorial', 100);
            $table->string('disciplina', 100);
            $table->integer('cantidad_ejemplares')->nullable()->default(0);
            $table->boolean('activo')->nullable()->default(true);
            $table->dateTime('fecha_alta')->nullable()->useCurrent();

            $table->index('titulo');
            $table->index('autor');
            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libros');
    }
};
