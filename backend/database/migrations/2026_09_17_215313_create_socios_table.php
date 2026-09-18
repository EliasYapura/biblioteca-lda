<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('socios', function (Blueprint $table) {
            $table->increments('id_socio');
            $table->string('apellido', 100);
            $table->string('nombres', 100);
            $table->string('dni', 8)->unique();
            $table->string('domicilio', 200);
            $table->string('localidad', 100);
            $table->string('provincia', 100);
            $table->string('telefono', 20);
            $table->string('correo', 100);
            $table->enum('tipo', ['alumno', 'profesor']);
            $table->text('carreras_o_materias')->nullable();
            $table->string('dni_frente_imagen', 255)->nullable();
            $table->string('dni_dorso_imagen', 255)->nullable();
            $table->boolean('activo')->nullable()->default(true);
            $table->boolean('sancionado')->nullable()->default(false);
            $table->dateTime('fecha_alta')->nullable()->useCurrent();

            $table->index('apellido');
            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('socios');
    }
};
