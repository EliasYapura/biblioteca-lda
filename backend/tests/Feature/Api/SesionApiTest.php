<?php

namespace Tests\Feature\Api;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Ingreso, sesión y cierre de sesión de la aplicación móvil con tokens de Sanctum.
 */
class SesionApiTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'clave-de-prueba';

    public function test_el_socio_ingresa_y_recibe_un_token_con_su_cuenta(): void
    {
        $usuario = $this->socioConCuenta('lramirez');

        $respuesta = $this->ingresar('lramirez')
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'Bearer')
            ->assertJsonPath('data.usuario.nombre_usuario', 'lramirez')
            ->assertJsonPath('data.socio.id_socio', $usuario->id_socio)
            ->assertJsonStructure(['data' => [
                'token', 'vence_el',
                'socio' => ['estado_cuenta' => ['sancionado', 'sanciones_vigentes', 'suspendido_hasta']],
            ]]);

        $this->withToken($respuesta->json('data.token'))
            ->getJson('/api/v1/cuenta')
            ->assertOk()
            ->assertJsonPath('data.usuario.id_usuario', $usuario->id_usuario);
    }

    public function test_la_respuesta_no_expone_la_contrasena_ni_el_dni_escaneado(): void
    {
        $this->socioConCuenta('lramirez');

        $json = $this->ingresar('lramirez')->assertCreated()->getContent();

        $this->assertStringNotContainsString('password', $json);
        $this->assertStringNotContainsString('dni_frente', $json);
        $this->assertStringNotContainsString('dni_dorso', $json);
    }

    public function test_contrasena_incorrecta_y_usuario_inexistente_responden_igual(): void
    {
        $this->socioConCuenta('lramirez');

        $incorrecta = $this->ingresar('lramirez', 'otra-clave')->assertUnauthorized();
        $inexistente = $this->ingresar('nadie')->assertUnauthorized();

        $incorrecta->assertJsonPath('codigo', 'credenciales_invalidas');
        $this->assertSame($incorrecta->json(), $inexistente->json());
    }

    public function test_un_usuario_inactivo_no_puede_ingresar(): void
    {
        $this->socioConCuenta('lramirez', activo: false);

        $this->ingresar('lramirez')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'credenciales_invalidas');
    }

    public function test_el_personal_no_recibe_token_aunque_la_clave_sea_correcta(): void
    {
        $admin = Usuario::factory()->administrador()->create([
            'nombre_usuario' => 'admin',
            'password_hash' => Hash::make(self::CLAVE),
        ]);

        $this->ingresar('admin')
            ->assertForbidden()
            ->assertJsonPath('codigo', 'solo_socios');

        $this->assertSame(0, $admin->tokens()->count());
    }

    public function test_un_socio_dado_de_baja_no_puede_ingresar(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $usuario->socio->forceFill(['activo' => false])->save();

        $this->ingresar('lramirez')
            ->assertForbidden()
            ->assertJsonPath('codigo', 'cuenta_inhabilitada');
    }

    public function test_reingresar_desde_el_mismo_dispositivo_reemplaza_el_token(): void
    {
        $usuario = $this->socioConCuenta('lramirez');

        $this->ingresar('lramirez', dispositivo: 'Pixel 7')->assertCreated();
        $this->ingresar('lramirez', dispositivo: 'Pixel 7')->assertCreated();
        $this->assertSame(1, $usuario->tokens()->count());

        $this->ingresar('lramirez', dispositivo: 'Tablet')->assertCreated();
        $this->assertSame(2, $usuario->tokens()->count());
    }

    public function test_sin_token_la_api_responde_401_en_json(): void
    {
        $this->getJson('/api/v1/cuenta')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'no_autenticado');
    }

    public function test_la_sesion_del_sistema_web_no_autentica_la_api(): void
    {
        $usuario = $this->socioConCuenta('lramirez');

        // Autenticado por sesión (guard web), sin token.
        $this->actingAs($usuario)
            ->getJson('/api/v1/cuenta')
            ->assertUnauthorized();
    }

    public function test_un_token_vencido_deja_de_servir(): void
    {
        $this->socioConCuenta('lramirez');
        $token = $this->ingresar('lramirez')->json('data.token');

        $this->travel(config('sanctum.expiration') + 1)->minutes();

        $this->withToken($token)
            ->getJson('/api/v1/cuenta')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'no_autenticado');
    }

    public function test_cerrar_sesion_revoca_solo_el_token_de_ese_dispositivo(): void
    {
        $this->socioConCuenta('lramirez');
        $telefono = $this->ingresar('lramirez', dispositivo: 'Telefono')->json('data.token');
        $tablet = $this->ingresar('lramirez', dispositivo: 'Tablet')->json('data.token');

        $this->withToken($telefono)->deleteJson('/api/v1/sesiones/actual')->assertNoContent();
        $this->olvidarAutenticacion();

        $this->withToken($telefono)->getJson('/api/v1/cuenta')->assertUnauthorized();
        $this->olvidarAutenticacion();
        $this->withToken($tablet)->getJson('/api/v1/cuenta')->assertOk();
    }

    public function test_si_dan_de_baja_al_socio_su_token_deja_de_servir(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $token = $this->ingresar('lramirez')->json('data.token');

        $usuario->socio->forceFill(['activo' => false])->save();

        $this->withToken($token)
            ->getJson('/api/v1/cuenta')
            ->assertForbidden()
            ->assertJsonPath('codigo', 'prohibido');
    }

    public function test_dar_de_baja_la_cuenta_desde_el_sistema_web_cierra_las_sesiones_de_la_app(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $this->ingresar('lramirez')->assertCreated();

        $this->actingAs(Usuario::factory()->administrador()->create())
            ->post(route('usuarios.baja', $usuario));

        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_cambiar_la_contrasena_desde_el_portal_cierra_las_sesiones_de_la_app(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $this->ingresar('lramirez')->assertCreated();

        $this->actingAs($usuario)->put(route('portal.perfil.password.update'), [
            'password_actual' => self::CLAVE,
            'password' => 'clave-nueva',
            'password_confirmation' => 'clave-nueva',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_la_cuenta_informa_la_suspension_vigente(): void
    {
        $usuario = $this->socioConCuenta('dluna');
        $usuario->socio->forceFill([
            'sancionado' => true,
            'sanciones_acumuladas' => 3,
            'suspendido_hasta' => now()->addDays(10),
        ])->save();

        $token = $this->ingresar('dluna')->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/cuenta')
            ->assertOk()
            ->assertJsonPath('data.socio.estado_cuenta.sanciones_vigentes', 3)
            ->assertJsonPath('data.socio.estado_cuenta.sanciones_para_suspender', Socio::SANCIONES_PARA_SUSPENDER)
            ->assertJsonPath('data.socio.estado_cuenta.dias_de_suspension_restantes', 10);
    }

    public function test_una_suspension_cumplida_no_se_informa_como_vigente(): void
    {
        $usuario = $this->socioConCuenta('dluna');
        $usuario->socio->forceFill([
            'sancionado' => true,
            'sanciones_acumuladas' => 3,
            'suspendido_hasta' => now()->subDay(),
        ])->save();

        $token = $this->ingresar('dluna')->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/cuenta')
            ->assertJsonPath('data.socio.estado_cuenta.sancionado', false)
            ->assertJsonPath('data.socio.estado_cuenta.sanciones_vigentes', 0)
            ->assertJsonPath('data.socio.estado_cuenta.suspendido_hasta', null);
    }

    public function test_el_ingreso_tiene_limite_de_intentos(): void
    {
        $this->socioConCuenta('lramirez');

        foreach (range(1, 5) as $intento) {
            $this->ingresar('lramirez', 'clave-mala')->assertUnauthorized();
        }

        $this->ingresar('lramirez', 'clave-mala')
            ->assertTooManyRequests()
            ->assertJsonPath('codigo', 'demasiados_intentos')
            ->assertHeader('Retry-After');
    }

    // --- Ayudas -----------------------------------------------------------------

    private function socioConCuenta(string $nombre, bool $activo = true): Usuario
    {
        return Usuario::factory()->socio()->create([
            'nombre_usuario' => $nombre,
            'password_hash' => Hash::make(self::CLAVE),
            'activo' => $activo,
        ])->fresh();
    }

    private function ingresar(string $nombre, string $clave = self::CLAVE, string $dispositivo = 'Pixel de prueba')
    {
        return $this->postJson('/api/v1/sesiones', [
            'nombre_usuario' => $nombre,
            'password' => $clave,
            'dispositivo' => $dispositivo,
        ]);
    }

    /**
     * El guard de Sanctum recuerda al usuario entre pedidos de una misma prueba; en
     * producción cada pedido empieza de cero.
     */
    private function olvidarAutenticacion(): void
    {
        $this->app['auth']->forgetGuards();
    }
}
