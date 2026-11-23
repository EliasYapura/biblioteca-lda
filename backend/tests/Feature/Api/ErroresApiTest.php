<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Formato uniforme de los errores de la API (docs/api-contrato.md, sección 2).
 */
class ErroresApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_ruta_inexistente_responde_404_en_json(): void
    {
        $this->getJson('/api/v1/no-existe')
            ->assertNotFound()
            ->assertExactJson(['mensaje' => 'El recurso solicitado no existe.', 'codigo' => 'no_encontrado']);
    }

    public function test_un_metodo_no_permitido_responde_405(): void
    {
        $this->getJson('/api/v1/sesiones')
            ->assertStatus(405)
            ->assertJsonPath('codigo', 'metodo_no_permitido');
    }

    public function test_la_api_responde_json_aunque_el_cliente_no_lo_pida(): void
    {
        // Sin "Accept: application/json": el sistema web redirigiría al formulario.
        $this->post('/api/v1/sesiones', [])
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('codigo', 'validacion')
            ->assertJsonStructure(['mensaje', 'codigo', 'errores' => ['nombre_usuario', 'password', 'cliente', 'dispositivo']]);
    }

    public function test_un_error_inesperado_no_expone_detalles_internos(): void
    {
        Exceptions::fake();
        Route::get('api/v1/prueba-error', fn () => throw new RuntimeException('SQLSTATE detalle interno'));

        $respuesta = $this->getJson('/api/v1/prueba-error')
            ->assertStatus(500)
            ->assertExactJson([
                'mensaje' => 'Ocurrió un error en el servidor. Intentar nuevamente más tarde.',
                'codigo' => 'error_servidor',
            ]);

        $this->assertStringNotContainsString('SQLSTATE', $respuesta->getContent());

        // Lo que no se le muestra al cliente sí queda registrado en el servidor.
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_las_paginas_web_no_usan_el_formato_de_la_api(): void
    {
        // Las páginas sólo traen el diseño: sin sesión ni token responden igual, y es el
        // navegador el que lleva al ingreso (resources/js/paginas/marco.js).
        $this->get(route('dashboard'))->assertOk()->assertSee('id="panel-personal"', false);
        $this->getJson('/api/v1/panel')->assertUnauthorized()->assertJsonPath('codigo', 'no_autenticado');
    }
}
