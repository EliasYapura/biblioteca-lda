<?php

namespace Tests\Feature;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Páginas de usuarios y configuración de la administración web.
 *
 * Las páginas sólo traen el diseño: los datos y las operaciones van por la API y se
 * prueban en Tests\Feature\Api\UsuarioApiTest y AdministracionApiTest.
 */
class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::factory()->administrador()->create(['nombre_usuario' => 'admin']);
    }

    public function test_un_usuario_socio_requiere_un_socio_sin_usuario(): void
    {
        $vinculado = Socio::factory()->create();
        Usuario::factory()->socio($vinculado)->create();
        $datos = ['nombre_usuario' => 'nuevo.socio', 'password' => 'secreto1', 'password_confirmation' => 'secreto1', 'rol' => 'socio'];

        $this->withToken($this->admin->createToken('web: prueba')->plainTextToken);

        $this->postJson('/api/v1/usuarios', $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_socio'], 'errores');

        $this->postJson('/api/v1/usuarios', $datos + ['id_socio' => $vinculado->id_socio])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_socio'], 'errores');

        $this->postJson('/api/v1/usuarios', $datos + ['id_socio' => Socio::factory()->create()->id_socio])
            ->assertCreated();
    }

    public function test_las_paginas_no_traen_datos_y_piden_el_permiso(): void
    {
        $usuario = Usuario::factory()->socio()->create(['nombre_usuario' => 'socio.visible']);

        foreach ([
            route('usuarios.index'),
            route('usuarios.create'),
            route('usuarios.show', $usuario->id_usuario),
            route('usuarios.edit', $usuario->id_usuario),
            route('usuarios.password.edit', $usuario->id_usuario),
        ] as $pagina) {
            $this->actingAs($this->admin)->get($pagina)
                ->assertOk()
                ->assertSee('data-permiso="usuarios.gestionar"', false)
                ->assertDontSee('socio.visible');
        }

        $this->actingAs($this->admin)->get(route('configuracion.edit'))
            ->assertOk()
            ->assertSee('data-permiso="configuracion.gestionar"', false);
    }

    public function test_las_operaciones_ya_no_van_al_servidor_web(): void
    {
        $usuario = Usuario::factory()->operador()->create();

        $this->actingAs($this->admin)->post('/usuarios', ['nombre_usuario' => 'otro'])->assertMethodNotAllowed();
        $this->actingAs($this->admin)->post("/usuarios/{$usuario->id_usuario}/baja")->assertNotFound();
        $this->actingAs($this->admin)->put("/usuarios/{$usuario->id_usuario}/password", ['password' => 'x'])->assertMethodNotAllowed();
        $this->actingAs($this->admin)->put('/configuracion', ['suspension_dias' => 20])->assertMethodNotAllowed();

        $this->assertTrue($usuario->fresh()->activo);
    }
}
