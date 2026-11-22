<?php

namespace Tests\Feature\Api;

use App\Models\Socio;
use App\Models\Usuario;
use App\Services\RegistroService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Registro de la cuenta del socio desde la aplicación (RF-01).
 */
class RegistroApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_socio_sin_cuenta_se_verifica_con_dni_y_correo(): void
    {
        $socio = $this->socio();

        $this->postJson('/api/v1/registro/verificacion', ['dni' => $socio->dni, 'correo' => $socio->correo])
            ->assertOk()
            ->assertJsonPath('data.habilitado', true);
    }

    public function test_el_correo_se_compara_sin_distinguir_mayusculas(): void
    {
        $socio = $this->socio(['correo' => 'lucia.ramirez@ejemplo.test']);

        $this->postJson('/api/v1/registro/verificacion', ['dni' => $socio->dni, 'correo' => 'Lucia.Ramirez@Ejemplo.test'])
            ->assertOk();
    }

    public function test_todos_los_rechazos_de_la_verificacion_responden_igual(): void
    {
        $sinCoincidencia = $this->socio();
        $deBaja = $this->socio(['activo' => false]);
        $conCuenta = $this->socio();
        Usuario::factory()->socio($conCuenta)->create();

        $casos = [
            'correo que no coincide' => ['dni' => $sinCoincidencia->dni, 'correo' => 'otro@ejemplo.test'],
            'DNI que no es de un socio' => ['dni' => '11111111', 'correo' => 'nadie@ejemplo.test'],
            'socio dado de baja' => ['dni' => $deBaja->dni, 'correo' => $deBaja->correo],
            'socio que ya tiene cuenta' => ['dni' => $conCuenta->dni, 'correo' => $conCuenta->correo],
        ];

        foreach ($casos as $caso => $datos) {
            $this->postJson('/api/v1/registro/verificacion', $datos)
                ->assertStatus(409)
                ->assertExactJson([
                    'mensaje' => RegistroService::MENSAJE_NO_HABILITADO,
                    'codigo' => 'regla_negocio',
                    'motivos' => [RegistroService::MENSAJE_NO_HABILITADO],
                ]);
        }
    }

    public function test_el_registro_crea_una_cuenta_de_socio_sin_abrir_sesion(): void
    {
        $socio = $this->socio();

        $this->registrar($socio, 'mquiroga')
            ->assertCreated()
            ->assertJsonPath('data.nombre_usuario', 'mquiroga')
            ->assertJsonPath('data.rol', Usuario::ROL_SOCIO)
            ->assertJsonPath('data.id_socio', $socio->id_socio)
            ->assertJsonMissingPath('data.token');

        $usuario = Usuario::where('nombre_usuario', 'mquiroga')->firstOrFail();
        $this->assertTrue(Hash::check('clave-nueva', $usuario->password_hash));
        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_con_la_cuenta_nueva_se_puede_ingresar(): void
    {
        $this->registrar($this->socio(), 'mquiroga')->assertCreated();

        $this->postJson('/api/v1/sesiones', [
            'nombre_usuario' => 'mquiroga',
            'password' => 'clave-nueva',
            'cliente' => 'app',
            'dispositivo' => 'Pixel de prueba',
        ])->assertCreated();
    }

    public function test_el_registro_vuelve_a_verificar_al_socio(): void
    {
        $socio = $this->socio();
        Usuario::factory()->socio($socio)->create();

        $this->registrar($socio, 'segunda.cuenta')
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio');

        $this->assertSame(1, Usuario::where('id_socio', $socio->id_socio)->count());
    }

    public function test_el_registro_exige_el_correo_de_la_ficha(): void
    {
        $socio = $this->socio();

        $this->postJson('/api/v1/registro', [
            'dni' => $socio->dni,
            'correo' => 'intruso@ejemplo.test',
            'nombre_usuario' => 'intruso',
            'password' => 'clave-nueva',
            'password_confirmation' => 'clave-nueva',
        ])->assertStatus(409);

        $this->assertDatabaseMissing('usuarios', ['nombre_usuario' => 'intruso']);
    }

    public function test_un_nombre_de_usuario_en_uso_es_un_error_de_validacion(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'ocupado']);

        $this->registrar($this->socio(), 'ocupado')
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'validacion')
            ->assertJsonPath('errores.nombre_usuario.0', 'Ese nombre de usuario ya está en uso.');
    }

    public function test_el_nombre_de_usuario_tiene_al_menos_4_caracteres(): void
    {
        $socio = $this->socio();

        // El mismo mínimo que pide la aplicación: un pedido directo no lo saltea.
        $this->registrar($socio, 'abc')
            ->assertUnprocessable()
            ->assertJsonPath('errores.nombre_usuario.0', 'El nombre de usuario debe tener al menos 4 caracteres.');

        $this->registrar($socio, 'abcd')->assertCreated();
    }

    public function test_valida_el_formato_de_los_datos(): void
    {
        $this->postJson('/api/v1/registro', [
            'dni' => '12.345.678',
            'correo' => 'no-es-un-correo',
            'nombre_usuario' => 'Con Espacios',
            'password' => '123',
            'password_confirmation' => '456',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dni', 'correo', 'nombre_usuario', 'password'], 'errores');
    }

    public function test_la_verificacion_tiene_limite_de_intentos(): void
    {
        foreach (range(1, 5) as $intento) {
            $this->postJson('/api/v1/registro/verificacion', ['dni' => '1111111'.$intento, 'correo' => 'x@ejemplo.test'])
                ->assertStatus(409);
        }

        $this->postJson('/api/v1/registro/verificacion', ['dni' => '22222222', 'correo' => 'x@ejemplo.test'])
            ->assertTooManyRequests();
    }

    // --- Ayudas -----------------------------------------------------------------

    private function socio(array $atributos = []): Socio
    {
        return Socio::factory()->create($atributos)->fresh();
    }

    private function registrar(Socio $socio, string $nombreUsuario)
    {
        return $this->postJson('/api/v1/registro', [
            'dni' => $socio->dni,
            'correo' => $socio->correo,
            'nombre_usuario' => $nombreUsuario,
            'password' => 'clave-nueva',
            'password_confirmation' => 'clave-nueva',
        ]);
    }
}
