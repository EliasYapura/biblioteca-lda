<?php

namespace Tests\Feature;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::factory()->administrador()->create(['nombre_usuario' => 'admin']);
    }

    public function test_crea_operador_con_nombre_en_minusculas_y_password_hasheada(): void
    {
        $this->actingAs($this->admin)->post(route('usuarios.store'), [
            'nombre_usuario' => '  Nuevo.Operador ',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'rol' => 'operador',
            'id_socio' => '',
        ])->assertRedirect(route('usuarios.index'));

        $usuario = Usuario::where('nombre_usuario', 'nuevo.operador')->firstOrFail();
        $this->assertTrue(Hash::check('secreta123', $usuario->password_hash));
        $this->assertNull($usuario->id_socio);
    }

    public function test_usuario_socio_requiere_socio_sin_usuario(): void
    {
        $socio = Socio::factory()->create();
        Usuario::factory()->socio($socio)->create();

        $datos = [
            'nombre_usuario' => 'otro.socio',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'rol' => 'socio',
        ];

        $this->actingAs($this->admin)->post(route('usuarios.store'), $datos)->assertSessionHasErrors('id_socio');
        $this->actingAs($this->admin)->post(route('usuarios.store'), $datos + ['id_socio' => $socio->id_socio])
            ->assertSessionHasErrors('id_socio');
    }

    public function test_nombre_de_usuario_unico_y_passwords_coincidentes(): void
    {
        $this->actingAs($this->admin)->post(route('usuarios.store'), [
            'nombre_usuario' => 'ADMIN',
            'password' => 'secreta123',
            'password_confirmation' => 'otra',
            'rol' => 'operador',
        ])->assertSessionHasErrors(['nombre_usuario', 'password']);
    }

    public function test_cambio_de_password_por_el_administrador(): void
    {
        $usuario = Usuario::factory()->operador()->create();

        $this->actingAs($this->admin)->put(route('usuarios.password.update', $usuario), [
            'password' => 'corta',
            'password_confirmation' => 'corta',
        ])->assertSessionHasErrors('password');

        $this->actingAs($this->admin)->put(route('usuarios.password.update', $usuario), [
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])->assertRedirect(route('usuarios.index'));

        $this->assertTrue(Hash::check('nueva-clave', $usuario->fresh()->password_hash));
    }

    public function test_baja_y_reactivacion(): void
    {
        $usuario = Usuario::factory()->operador()->create();

        $this->actingAs($this->admin)->post(route('usuarios.baja', $usuario));
        $this->assertFalse($usuario->fresh()->activo);

        $this->actingAs($this->admin)->post(route('usuarios.reactivar', $usuario));
        $this->assertTrue($usuario->fresh()->activo);
    }

    public function test_el_administrador_no_puede_darse_de_baja_ni_quitarse_el_rol(): void
    {
        $this->actingAs($this->admin)->post(route('usuarios.baja', $this->admin))->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->activo);

        $this->actingAs($this->admin)->put(route('usuarios.update', $this->admin), [
            'nombre_usuario' => 'admin',
            'rol' => 'operador',
        ])->assertSessionHas('error');
        $this->assertSame('administrador', $this->admin->fresh()->rol);
    }

    public function test_pantallas_de_usuarios(): void
    {
        $usuario = Usuario::factory()->socio()->create();

        $this->actingAs($this->admin)->get(route('usuarios.index'))->assertOk()->assertSee($usuario->nombre_usuario);
        $this->actingAs($this->admin)->get(route('usuarios.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('usuarios.show', $usuario))->assertOk()->assertSee('Socio Vinculado');
        $this->actingAs($this->admin)->get(route('usuarios.edit', $usuario))->assertOk();
        $this->actingAs($this->admin)->get(route('usuarios.password.edit', $usuario))->assertOk();
    }
}
