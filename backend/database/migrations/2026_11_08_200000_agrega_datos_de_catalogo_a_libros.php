<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos que necesita el catálogo público de la aplicación móvil (Etapa 2).
 *
 * - descripcion: texto que se muestra en el detalle; el listado usa una versión recortada.
 * - portada: nombre del archivo de imagen, guardado en el disco privado y servido por la API.
 * - destacado: lo marca el personal desde el sistema web.
 *
 * Las tres son opcionales: los libros que ya existen siguen siendo válidos sin cargarlas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('libros', function (Blueprint $table) {
            $table->text('descripcion')->nullable()->after('disciplina');
            $table->string('portada', 255)->nullable()->after('descripcion');
            $table->boolean('destacado')->default(false)->after('portada')->index();
        });
    }

    public function down(): void
    {
        Schema::table('libros', function (Blueprint $table) {
            $table->dropIndex(['destacado']);
            $table->dropColumn(['descripcion', 'portada', 'destacado']);
        });
    }
};
