<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->increments('id_usuario');
            $table->string('nombre_usuario', 50)->unique();
            $table->string('password_hash', 255);
            $table->enum('rol', ['administrador', 'operador', 'socio']);
            $table->unsignedInteger('id_socio')->nullable();
            $table->boolean('activo')->nullable()->default(true);
            $table->dateTime('fecha_creacion')->nullable()->useCurrent();

            $table->index('id_socio');
            $table->index('rol');

            $table->foreign('id_socio')->references('id_socio')->on('socios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
