<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_usuario_activo_inicia_sesion(): void
    {
        $usuario = Usuario::factory()->operador()->create(['nombre_usuario' => 'operador1']);

        $this->post(route('login.store'), ['nombre_usuario' => 'operador1', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_hash_bcrypt_del_legacy_es_compatible(): void
    {
        // Los hashes del sistema original se generaron con password_hash() de PHP ($2y$).
        Usuario::factory()->create([
            'nombre_usuario' => 'legacy',
            'password_hash' => password_hash('clave-legacy', PASSWORD_DEFAULT),
        ]);

        $this->post(route('login.store'), ['nombre_usuario' => 'legacy', 'password' => 'clave-legacy']);

        $this->assertAuthenticated();
    }

    public function test_usuario_inactivo_no_puede_ingresar(): void
    {
        Usuario::factory()->inactivo()->create(['nombre_usuario' => 'inactivo']);

        $this->post(route('login.store'), ['nombre_usuario' => 'inactivo', 'password' => 'password'])
            ->assertSessionHasErrors('nombre_usuario');

        $this->assertGuest();
    }

    public function test_password_incorrecta_no_autentica(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'admin', 'password_hash' => Hash::make('correcta')]);

        $this->post(route('login.store'), ['nombre_usuario' => 'admin', 'password' => 'incorrecta'])
            ->assertSessionHasErrors('nombre_usuario');

        $this->assertGuest();
    }

    public function test_logout_cierra_la_sesion(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_menu_muestra_opciones_segun_rol(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Socios')
            ->assertSee('Usuarios');

        $this->actingAs(Usuario::factory()->operador()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Socios')
            ->assertDontSee(route('usuarios.index'));

        $this->actingAs(Usuario::factory()->socio()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mis Préstamos')
            ->assertDontSee(route('socios.index'));
    }

    public function test_operador_no_accede_a_usuarios(): void
    {
        $this->actingAs(Usuario::factory()->operador()->create())
            ->get(route('usuarios.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_socio_no_accede_a_gestion(): void
    {
        $socio = Usuario::factory()->socio()->create();

        $this->actingAs($socio)->get(route('socios.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($socio)->get(route('prestamos.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($socio)->get(route('informes.index'))->assertRedirect(route('dashboard'));
    }

    public function test_personal_no_accede_al_portal_del_socio(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create())
            ->get(route('portal.perfil'))
            ->assertRedirect(route('dashboard'));
    }
}
