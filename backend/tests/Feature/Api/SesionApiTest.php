<?php

namespace Tests\Feature\Api;

use App\Models\Socio;
use App\Models\Usuario;
use App\Support\Permiso;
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

    public function test_el_personal_ingresa_por_la_api_con_los_permisos_de_su_rol(): void
    {
        Usuario::factory()->administrador()->create(['nombre_usuario' => 'admin', 'password_hash' => Hash::make(self::CLAVE)]);
        Usuario::factory()->operador()->create(['nombre_usuario' => 'operador', 'password_hash' => Hash::make(self::CLAVE)]);

        $admin = $this->ingresar('admin', cliente: 'web')
            ->assertCreated()
            ->assertJsonPath('data.usuario.rol', Usuario::ROL_ADMINISTRADOR)
            ->assertJsonPath('data.socio', null);
        $operador = $this->ingresar('operador', cliente: 'web')->assertCreated();

        $this->assertEqualsCanonicalizing(Permiso::delRol(Usuario::ROL_ADMINISTRADOR), $admin->json('data.permisos'));
        $this->assertContains(Permiso::USUARIOS_GESTIONAR, $admin->json('data.permisos'));
        $this->assertNotContains(Permiso::USUARIOS_GESTIONAR, $operador->json('data.permisos'));
        $this->assertNotContains(Permiso::CUENTA_PROPIA, $operador->json('data.permisos'));
    }

    public function test_el_personal_no_accede_a_la_cuenta_propia_de_un_socio(): void
    {
        Usuario::factory()->operador()->create(['nombre_usuario' => 'operador', 'password_hash' => Hash::make(self::CLAVE)]);
        $token = $this->ingresar('operador', cliente: 'web')->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/cuenta')
            ->assertForbidden()
            ->assertJsonPath('codigo', 'prohibido');
    }

    public function test_la_sesion_actual_devuelve_el_usuario_y_sus_permisos(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $token = $this->ingresar('lramirez')->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/sesiones/actual')
            ->assertOk()
            ->assertJsonPath('data.usuario.id_usuario', $usuario->id_usuario)
            ->assertJsonPath('data.socio.id_socio', $usuario->id_socio)
            ->assertJsonPath('data.permisos', Permiso::delRol(Usuario::ROL_SOCIO))
            ->assertJsonStructure(['data' => ['vence_el']]);
    }

    public function test_un_cambio_de_rol_se_aplica_en_el_pedido_siguiente(): void
    {
        $admin = Usuario::factory()->administrador()->create(['nombre_usuario' => 'admin', 'password_hash' => Hash::make(self::CLAVE)]);
        $token = $this->ingresar('admin', cliente: 'web')->json('data.token');

        $admin->forceFill(['rol' => Usuario::ROL_OPERADOR])->save();

        $permisos = $this->withToken($token)->getJson('/api/v1/sesiones/actual')->assertOk()->json('data.permisos');
        $this->assertNotContains(Permiso::USUARIOS_GESTIONAR, $permisos);
        $this->assertContains(Permiso::PRESTAMOS_GESTIONAR, $permisos);
    }

    public function test_el_token_de_un_usuario_dado_de_baja_deja_de_servir(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $token = $this->ingresar('lramirez')->json('data.token');

        // La baja desde la administración revoca los tokens; acá se apaga sólo la marca,
        // para comprobar que la API la revisa en cada pedido aunque el token siga en la base.
        $usuario->forceFill(['activo' => false])->save();

        $this->withToken($token)
            ->getJson('/api/v1/sesiones/actual')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'no_autenticado');
    }

    public function test_el_cliente_es_obligatorio_y_solo_puede_ser_app_o_web(): void
    {
        $this->socioConCuenta('lramirez');

        $this->ingresar('lramirez', cliente: 'escritorio')
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('cliente', 'errores');
    }

    public function test_en_el_navegador_cada_ingreso_tiene_su_propio_token(): void
    {
        $usuario = $this->socioConCuenta('lramirez');

        $primera = $this->ingresar('lramirez', cliente: 'web', dispositivo: 'Chrome')->json('data.token');
        $segunda = $this->ingresar('lramirez', cliente: 'web', dispositivo: 'Chrome')->json('data.token');

        $this->assertSame(2, $usuario->tokens()->count());
        $this->withToken($primera)->getJson('/api/v1/sesiones/actual')->assertOk();
        $this->olvidarAutenticacion();
        $this->withToken($segunda)->getJson('/api/v1/sesiones/actual')->assertOk();
    }

    public function test_el_token_del_navegador_vence_antes_que_el_de_la_aplicacion(): void
    {
        $this->socioConCuenta('lramirez');
        $web = $this->ingresar('lramirez', cliente: 'web', dispositivo: 'Chrome')->json('data.token');
        $app = $this->ingresar('lramirez', cliente: 'app', dispositivo: 'Pixel 7')->json('data.token');

        $this->travel(config('sanctum.vigencia.web') + 1)->minutes();

        $this->withToken($web)->getJson('/api/v1/sesiones/actual')->assertUnauthorized();
        $this->olvidarAutenticacion();
        $this->withToken($app)->getJson('/api/v1/sesiones/actual')->assertOk();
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

        $this->travel(config('sanctum.vigencia.app') + 1)->minutes();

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

    public function test_dar_de_baja_la_cuenta_desde_la_administracion_cierra_las_sesiones_de_la_app(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $this->ingresar('lramirez')->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->withToken(Usuario::factory()->administrador()->create()->createToken('web: prueba')->plainTextToken)
            ->deleteJson("/api/v1/usuarios/{$usuario->id_usuario}")
            ->assertNoContent();

        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_cambiar_la_contrasena_desde_el_portal_cierra_las_sesiones_de_la_app(): void
    {
        $usuario = $this->socioConCuenta('lramirez');
        $this->ingresar('lramirez')->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->withToken($usuario->createToken('web: Firefox')->plainTextToken)
            ->putJson('/api/v1/cuenta/password', [
                'password_actual' => self::CLAVE,
                'password' => 'clave-nueva',
                'password_confirmation' => 'clave-nueva',
            ])->assertNoContent();

        // Queda sólo la sesión del portal desde la que se cambió.
        $this->assertSame(['web: Firefox'], $usuario->tokens()->pluck('name')->all());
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

    private function ingresar(
        string $nombre,
        string $clave = self::CLAVE,
        string $dispositivo = 'Pixel de prueba',
        string $cliente = 'app',
    ) {
        return $this->postJson('/api/v1/sesiones', [
            'nombre_usuario' => $nombre,
            'password' => $clave,
            'cliente' => $cliente,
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
