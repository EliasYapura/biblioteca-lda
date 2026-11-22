<?php

namespace Tests\Feature\Api;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Usuarios por la API, sólo para el administrador (docs/api-contrato.md, 11.1).
 */
class UsuarioApiTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Usuario::factory()->administrador()->create(['nombre_usuario' => 'admin']);
    }

    public function test_lista_los_usuarios_con_los_dados_de_baja_y_su_socio(): void
    {
        $socio = Socio::factory()->create(['apellido' => 'Cabrera']);
        Usuario::factory()->socio($socio)->create(['nombre_usuario' => 'jcabrera']);
        Usuario::factory()->operador()->inactivo()->create(['nombre_usuario' => 'operador.viejo']);

        $this->comoAdmin()->getJson('/api/v1/usuarios')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.nombre_usuario', 'admin')
            ->assertJsonPath('data.1.activo', false)
            ->assertJsonPath('data.2.socio.apellido', 'Cabrera')
            ->assertJsonMissingPath('data.0.password_hash');

        $this->getJson('/api/v1/usuarios?buscar=cabrera')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_crea_un_usuario_socio_vinculado_a_una_ficha_libre(): void
    {
        $socio = Socio::factory()->create();

        $respuesta = $this->comoAdmin()->postJson('/api/v1/usuarios', [
            'nombre_usuario' => '  LPerez ',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
            'rol' => Usuario::ROL_SOCIO,
            'id_socio' => $socio->id_socio,
        ])
            ->assertCreated()
            ->assertJsonPath('data.nombre_usuario', 'lperez')
            ->assertJsonPath('data.id_socio', $socio->id_socio);

        $usuario = Usuario::findOrFail($respuesta->json('data.id_usuario'));
        $respuesta->assertHeader('Location', route('api.usuarios.show', $usuario));
        $this->assertTrue(Hash::check('clave-segura', $usuario->password_hash));

        $this->postJson('/api/v1/usuarios', [
            'nombre_usuario' => 'lperez',
            'password' => 'corta',
            'rol' => Usuario::ROL_SOCIO,
            'id_socio' => $socio->id_socio,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre_usuario', 'password', 'id_socio'], 'errores');
    }

    public function test_un_usuario_del_personal_no_queda_vinculado_a_un_socio(): void
    {
        $socio = Socio::factory()->create();

        $this->comoAdmin()->postJson('/api/v1/usuarios', [
            'nombre_usuario' => 'nuevo.operador',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
            'rol' => Usuario::ROL_OPERADOR,
            'id_socio' => $socio->id_socio,
        ])
            ->assertCreated()
            ->assertJsonPath('data.id_socio', null);
    }

    public function test_modifica_solo_lo_que_llega_y_cierra_las_sesiones_si_cambia_el_acceso(): void
    {
        $usuario = Usuario::factory()->operador()->create(['nombre_usuario' => 'operador']);
        $usuario->createToken('app: Pixel');

        $this->comoAdmin()->patchJson("/api/v1/usuarios/{$usuario->id_usuario}", ['nombre_usuario' => 'Operador.Turno.Tarde'])
            ->assertOk()
            ->assertJsonPath('data.nombre_usuario', 'operador.turno.tarde')
            ->assertJsonPath('data.rol', Usuario::ROL_OPERADOR);
        $this->assertSame(1, $usuario->tokens()->count());

        $this->patchJson("/api/v1/usuarios/{$usuario->id_usuario}", ['rol' => Usuario::ROL_ADMINISTRADOR])
            ->assertOk()
            ->assertJsonPath('data.rol', Usuario::ROL_ADMINISTRADOR);
        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_pasar_a_socio_exige_una_ficha_si_no_tenia(): void
    {
        $usuario = Usuario::factory()->operador()->create();
        $socio = Socio::factory()->create();

        $this->comoAdmin()->patchJson("/api/v1/usuarios/{$usuario->id_usuario}", ['rol' => Usuario::ROL_SOCIO])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_socio'], 'errores');

        $this->patchJson("/api/v1/usuarios/{$usuario->id_usuario}", ['rol' => Usuario::ROL_SOCIO, 'id_socio' => $socio->id_socio])
            ->assertOk()
            ->assertJsonPath('data.socio.id_socio', $socio->id_socio);

        // Ya vinculado, cambiar el nombre no pide la ficha otra vez.
        $this->patchJson("/api/v1/usuarios/{$usuario->id_usuario}", ['nombre_usuario' => 'socio.nuevo'])
            ->assertOk()
            ->assertJsonPath('data.id_socio', $socio->id_socio);
    }

    public function test_el_administrador_no_se_quita_el_rol_ni_se_da_de_baja(): void
    {
        $this->comoAdmin()->patchJson("/api/v1/usuarios/{$this->admin->id_usuario}", ['rol' => Usuario::ROL_OPERADOR])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio');

        $this->deleteJson("/api/v1/usuarios/{$this->admin->id_usuario}")->assertStatus(409);

        $this->admin->refresh();
        $this->assertTrue($this->admin->activo);
        $this->assertSame(Usuario::ROL_ADMINISTRADOR, $this->admin->rol);
    }

    public function test_baja_y_reactivacion(): void
    {
        $usuario = Usuario::factory()->operador()->create();
        $usuario->createToken('web: Firefox');

        $this->comoAdmin()->deleteJson("/api/v1/usuarios/{$usuario->id_usuario}")->assertNoContent();
        $this->assertFalse($usuario->fresh()->activo);
        $this->assertSame(0, $usuario->tokens()->count());
        $this->deleteJson("/api/v1/usuarios/{$usuario->id_usuario}")->assertStatus(409);

        $this->postJson("/api/v1/usuarios/{$usuario->id_usuario}/reactivacion")
            ->assertOk()
            ->assertJsonPath('data.activo', true);
        $this->postJson("/api/v1/usuarios/{$usuario->id_usuario}/reactivacion")->assertStatus(409);
    }

    public function test_asignar_una_contrasena_cierra_todas_sus_sesiones(): void
    {
        $usuario = Usuario::factory()->socio()->create();
        $usuario->createToken('app: Pixel');
        $usuario->createToken('web: Firefox');

        $this->comoAdmin()->putJson("/api/v1/usuarios/{$usuario->id_usuario}/password", [
            'password' => 'otra-clave',
            'password_confirmation' => 'otra-clave',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('otra-clave', $usuario->fresh()->password_hash));
        $this->assertSame(0, $usuario->tokens()->count());

        $this->putJson("/api/v1/usuarios/{$usuario->id_usuario}/password", ['password' => 'otra-clave'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password'], 'errores');
    }

    public function test_el_operador_no_gestiona_usuarios(): void
    {
        $operador = Usuario::factory()->operador()->create();

        $this->como($operador)->getJson('/api/v1/usuarios')->assertForbidden()->assertJsonPath('codigo', 'prohibido');
        $this->deleteJson("/api/v1/usuarios/{$this->admin->id_usuario}")->assertForbidden();
        $this->assertTrue($this->admin->fresh()->activo);
    }

    // --- Ayudas -----------------------------------------------------------------

    private function comoAdmin(): static
    {
        return $this->como($this->admin);
    }

    private function como(Usuario $usuario): static
    {
        return $this->withToken($usuario->createToken('prueba')->plainTextToken);
    }
}
