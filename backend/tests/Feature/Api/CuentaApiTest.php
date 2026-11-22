<?php

namespace Tests\Feature\Api;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Contraseña y DNI de la propia cuenta del socio (docs/api-contrato.md, 4.7 y 4.8).
 */
class CuentaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cambia_la_contrasena_y_conserva_solo_la_sesion_actual(): void
    {
        $usuario = Usuario::factory()->socio()->create();
        $usuario->createToken('app: Pixel');
        $actual = $usuario->createToken('web: Firefox')->plainTextToken;

        $this->withToken($actual)->putJson('/api/v1/cuenta/password', [
            'password_actual' => 'password',
            'password' => 'clave-nueva',
            'password_confirmation' => 'clave-nueva',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('clave-nueva', $usuario->fresh()->password_hash));
        $this->assertSame(['web: Firefox'], $usuario->tokens()->pluck('name')->all());
        $this->getJson('/api/v1/cuenta')->assertOk();
    }

    public function test_exige_la_contrasena_actual_y_una_distinta(): void
    {
        $usuario = Usuario::factory()->socio()->create();

        $this->como($usuario)->putJson('/api/v1/cuenta/password', [
            'password_actual' => 'no-es-esta',
            'password' => 'password',
            'password_confirmation' => 'otra',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password_actual', 'password'], 'errores');

        $this->assertTrue(Hash::check('password', $usuario->fresh()->password_hash));
    }

    public function test_el_socio_ve_su_propio_dni_sin_cache(): void
    {
        Storage::fake('local');
        $socio = Socio::factory()->create(['dni' => '41222333']);
        $socio->asignarImagenDni('frente', UploadedFile::fake()->create('frente.jpg', 100, 'image/jpeg'));
        $socio->save();

        $this->como(Usuario::factory()->socio($socio)->create())->get('/api/v1/cuenta/dni/frente')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->getJson('/api/v1/cuenta/dni/dorso')->assertNotFound()->assertJsonPath('codigo', 'no_encontrado');
        $this->getJson('/api/v1/cuenta/dni/costado')->assertNotFound();
    }

    public function test_el_personal_no_usa_la_cuenta_del_socio(): void
    {
        $this->como(Usuario::factory()->operador()->create())->putJson('/api/v1/cuenta/password', [
            'password_actual' => 'password',
            'password' => 'clave-nueva',
            'password_confirmation' => 'clave-nueva',
        ])->assertForbidden();

        $this->getJson('/api/v1/cuenta/dni/frente')->assertForbidden();
    }

    private function como(Usuario $usuario): static
    {
        return $this->withToken($usuario->createToken('prueba')->plainTextToken);
    }
}
