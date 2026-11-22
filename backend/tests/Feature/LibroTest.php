<?php

namespace Tests\Feature;

use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Páginas de libros y ejemplares de la administración web.
 *
 * Las páginas sólo traen el diseño: los datos y las operaciones van por la API y se
 * prueban en Tests\Feature\Api\LibroApiTest.
 */
class LibroTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_paginas_no_traen_datos_y_piden_el_permiso(): void
    {
        $libro = Libro::factory()->create(['titulo' => 'Redes de Computadoras']);
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'RED-001']);
        $operador = Usuario::factory()->operador()->create();

        foreach ([
            route('libros.index'),
            route('libros.create'),
            route('libros.show', $libro->id_libro),
            route('libros.edit', $libro->id_libro),
            route('libros.ejemplares.index', $libro->id_libro),
        ] as $pagina) {
            $this->actingAs($operador)->get($pagina)
                ->assertOk()
                ->assertSee('data-permiso="libros.gestionar"', false)
                ->assertDontSee('Redes de Computadoras')
                ->assertDontSee('RED-001');
        }
    }

    public function test_las_paginas_indican_el_libro_a_la_api(): void
    {
        $operador = Usuario::factory()->operador()->create();

        $this->actingAs($operador)->get(route('libros.show', 7))->assertSee('data-id-libro="7"', false);
        $this->actingAs($operador)->get(route('libros.edit', 7))->assertSee('data-id-libro="7"', false);
        $this->actingAs($operador)->get(route('libros.ejemplares.index', 7))->assertSee('data-id-libro="7"', false);
    }

    public function test_las_operaciones_ya_no_van_al_servidor_web(): void
    {
        $libro = Libro::factory()->create();
        $ejemplar = Ejemplar::factory()->for($libro)->create();
        $operador = Usuario::factory()->operador()->create();

        $this->actingAs($operador)->post('/libros', ['titulo' => 'Otro'])->assertMethodNotAllowed();
        $this->actingAs($operador)->delete("/libros/{$libro->id_libro}", ['motivo' => 'Baja'])->assertMethodNotAllowed();
        $this->actingAs($operador)->post("/libros/{$libro->id_libro}/ejemplares", ['codigo_ejemplar' => 'X'])->assertMethodNotAllowed();
        $this->actingAs($operador)->delete("/ejemplares/{$ejemplar->id_ejemplar}", ['motivo' => 'Baja'])->assertNotFound();

        $this->assertTrue($libro->fresh()->activo);
        $this->assertTrue($ejemplar->fresh()->activo);
    }
}
