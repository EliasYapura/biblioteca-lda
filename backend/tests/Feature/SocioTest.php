<?php

namespace Tests\Feature;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Páginas de socios de la administración web.
 *
 * Las páginas sólo traen el diseño: los datos y las operaciones van por la API y se
 * prueban en Tests\Feature\Api\SocioApiTest.
 */
class SocioTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_paginas_no_traen_datos_y_piden_el_permiso(): void
    {
        $socio = Socio::factory()->sancionado()->create(['apellido' => 'Figueroa', 'dni' => '40123456']);
        $operador = Usuario::factory()->operador()->create();

        foreach ([
            route('socios.index'),
            route('socios.create'),
            route('socios.show', $socio->id_socio),
            route('socios.edit', $socio->id_socio),
        ] as $pagina) {
            $this->actingAs($operador)->get($pagina)
                ->assertOk()
                ->assertSee('data-permiso="socios.gestionar"', false)
                ->assertDontSee('Figueroa')
                ->assertDontSee('40123456');
        }
    }

    public function test_la_ficha_y_la_edicion_indican_el_socio_a_la_api(): void
    {
        $operador = Usuario::factory()->operador()->create();

        $this->actingAs($operador)->get(route('socios.show', 15))
            ->assertOk()
            ->assertSee('data-id-socio="15"', false)
            ->assertSee('data-ruta="/socios/15/sancion"', false);

        $this->actingAs($operador)->get(route('socios.edit', 15))
            ->assertOk()
            ->assertSee('data-id-socio="15"', false);
    }

    public function test_las_operaciones_ya_no_van_al_servidor_web(): void
    {
        $socio = Socio::factory()->create();
        $operador = Usuario::factory()->operador()->create();

        $this->actingAs($operador)->post('/socios', ['apellido' => 'Pérez'])->assertMethodNotAllowed();
        $this->actingAs($operador)->delete("/socios/{$socio->id_socio}", ['motivo' => 'Baja'])->assertMethodNotAllowed();
        $this->actingAs($operador)->get("/socios/{$socio->id_socio}/dni/frente")->assertNotFound();

        $this->assertTrue($socio->fresh()->activo);
    }
}
