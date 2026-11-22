<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_la_pagina_de_ingreso_se_muestra_aunque_haya_sesion(): void
    {
        // El token vive en la pestaña: una pestaña nueva tiene que poder ingresar.
        $this->actingAs(Usuario::factory()->create())
            ->get(route('login'))
            ->assertOk()
            ->assertSee('id="form-ingreso"', false);
    }

    public function test_el_puente_abre_la_sesion_web_con_el_token(): void
    {
        $usuario = Usuario::factory()->operador()->create();
        $token = $usuario->createToken('web: Firefox')->plainTextToken;

        $this->withToken($token)->postJson(route('login.puente'))->assertNoContent();

        $this->assertAuthenticatedAs($usuario, 'web');
    }

    public function test_el_puente_no_abre_la_sesion_sin_un_token_valido(): void
    {
        $this->postJson(route('login.puente'))->assertUnauthorized();
        $this->withToken('1|no-es-un-token')->postJson(route('login.puente'))->assertUnauthorized();

        $inactivo = Usuario::factory()->inactivo()->create();
        $this->withToken($inactivo->createToken('web: Firefox')->plainTextToken)
            ->postJson(route('login.puente'))
            ->assertUnauthorized();

        $this->assertGuest('web');
    }

    public function test_hash_bcrypt_del_legacy_es_compatible(): void
    {
        // Los hashes del sistema original se generaron con password_hash() de PHP ($2y$).
        Usuario::factory()->create([
            'nombre_usuario' => 'legacy',
            'password_hash' => password_hash('clave-legacy', PASSWORD_DEFAULT),
        ]);

        $this->postJson('/api/v1/sesiones', [
            'nombre_usuario' => 'legacy',
            'password' => 'clave-legacy',
            'cliente' => 'web',
            'dispositivo' => 'Firefox en Windows',
        ])->assertCreated();
    }

    public function test_logout_cierra_la_sesion(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_el_menu_indica_el_permiso_de_cada_opcion_y_no_depende_del_usuario(): void
    {
        $administrador = $this->actingAs(Usuario::factory()->administrador()->create())->get(route('dashboard'));
        $operador = $this->actingAs(Usuario::factory()->operador()->create())->get(route('dashboard'));

        $administrador->assertOk()
            ->assertSee('data-permiso="socios.gestionar"', false)
            ->assertSee('data-permiso="usuarios.gestionar"', false)
            ->assertSee('data-permiso="cuenta.propia"', false);

        // El mismo menú para todos: lo arma el navegador con los permisos de la sesión.
        $this->assertSame(
            substr_count($administrador->getContent(), 'data-permiso='),
            substr_count($operador->getContent(), 'data-permiso='),
        );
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
