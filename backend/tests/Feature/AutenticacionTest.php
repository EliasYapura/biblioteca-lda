<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Acceso a la interfaz web desde la etapa 3: el ingreso es por la API y el token queda en
 * el navegador. Las páginas no piden sesión, porque no traen datos: cada una declara el
 * permiso que necesita y los datos los protege la API (ver también Api\SesionApiTest).
 */
class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_paginas_no_piden_sesion_y_declaran_su_permiso(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('id="form-ingreso"', false);
        $this->get(route('dashboard'))->assertOk();

        foreach ([
            'socios.index' => 'socios.gestionar',
            'libros.index' => 'libros.gestionar',
            'prestamos.index' => 'prestamos.gestionar',
            'reservas.index' => 'reservas.gestionar',
            'solicitudes.index' => 'solicitudes.resolver',
            'informes.index' => 'prestamos.gestionar',
            'usuarios.index' => 'usuarios.gestionar',
            'configuracion.edit' => 'configuracion.gestionar',
            'portal.perfil' => 'cuenta.propia',
        ] as $ruta => $permiso) {
            $this->get(route($ruta))
                ->assertOk()
                ->assertSee("data-permiso=\"{$permiso}\"", false);
        }
    }

    public function test_el_servidor_web_no_guarda_sesion(): void
    {
        // Ya no hay ingreso, puente ni cierre de sesión contra el servidor web.
        $this->post('/login', ['nombre_usuario' => 'admin', 'password' => 'password'])->assertMethodNotAllowed();
        $this->post('/login/puente')->assertNotFound();
        $this->post('/logout')->assertNotFound();

        // Las páginas no abren sesión: no dejan su cookie ni la del token CSRF.
        $this->get(route('socios.index'))
            ->assertOk()
            ->assertCookieMissing(config('session.cookie'))
            ->assertCookieMissing('XSRF-TOKEN');

        $this->assertGuest('web');
    }

    public function test_sin_token_los_datos_no_salen_de_la_api(): void
    {
        $this->getJson('/api/v1/socios')->assertUnauthorized();
        $this->getJson('/api/v1/sesiones/actual')->assertUnauthorized();
    }

    public function test_cada_rol_solo_obtiene_los_datos_de_su_permiso(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = Usuario::factory()->socio()->create();

        $this->comoUsuario($operador)->getJson('/api/v1/socios')->assertOk();
        $this->getJson('/api/v1/usuarios')->assertForbidden();

        $this->comoUsuario($socio)->getJson('/api/v1/cuenta')->assertOk();
        $this->getJson('/api/v1/socios')->assertForbidden();
        $this->getJson('/api/v1/prestamos?estado=todos&id_socio=999')->assertOk(); // sólo los suyos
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

    public function test_el_menu_indica_el_permiso_de_cada_opcion_y_no_depende_del_usuario(): void
    {
        $administrador = $this->actingAs(Usuario::factory()->administrador()->create())->get(route('dashboard'));
        $anonimo = $this->get(route('dashboard'));

        $administrador->assertOk()
            ->assertSee('data-permiso="socios.gestionar"', false)
            ->assertSee('data-permiso="usuarios.gestionar"', false)
            ->assertSee('data-permiso="cuenta.propia"', false);

        // El mismo menú para todos: lo arma el navegador con los permisos de la sesión.
        $this->assertSame(
            substr_count($administrador->getContent(), 'data-permiso='),
            substr_count($anonimo->getContent(), 'data-permiso='),
        );
    }

    private function comoUsuario(Usuario $usuario): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($usuario->createToken('web: prueba')->plainTextToken);
    }
}
