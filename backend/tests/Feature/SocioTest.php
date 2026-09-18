<?php

namespace Tests\Feature;

use App\Models\Prestamo;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->operador = Usuario::factory()->operador()->create();
    }

    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'apellido' => 'Pérez',
            'nombres' => 'Lucía',
            'dni' => '40123456',
            'domicilio' => 'Av. Siempreviva 742',
            'localidad' => 'Caleta Olivia',
            'provincia' => 'Santa Cruz',
            'telefono' => '2974000000',
            'correo' => 'lucia.perez@example.com',
            'tipo' => 'alumno',
            'carreras_o_materias' => 'Ingeniería en Sistemas',
            'dni_frente' => UploadedFile::fake()->create('frente.jpg', 200, 'image/jpeg'),
            'dni_dorso' => UploadedFile::fake()->create('dorso.jpg', 200, 'image/jpeg'),
        ], $cambios);
    }

    public function test_listado_muestra_solo_socios_activos(): void
    {
        Socio::factory()->create(['apellido' => 'Visible']);
        Socio::factory()->inactivo()->create(['apellido' => 'Oculto']);

        $this->actingAs($this->operador)
            ->get(route('socios.index'))
            ->assertOk()
            ->assertSee('Visible')
            ->assertDontSee('Oculto');
    }

    public function test_crea_socio_y_guarda_imagenes_del_dni(): void
    {
        $this->actingAs($this->operador)
            ->post(route('socios.store'), $this->datosValidos())
            ->assertRedirect(route('socios.index'))
            ->assertSessionHas('success');

        $socio = Socio::where('dni', '40123456')->firstOrFail();

        $this->assertStringStartsWith('40123456_dni_frente_', $socio->dni_frente_imagen);
        Storage::disk('local')->assertExists('dni/'.$socio->dni_frente_imagen);
        Storage::disk('local')->assertExists('dni/'.$socio->dni_dorso_imagen);
        $this->assertTrue($socio->activo);
        $this->assertFalse($socio->sancionado);
    }

    public function test_dni_debe_ser_unico(): void
    {
        Socio::factory()->create(['dni' => '40123456']);

        $this->actingAs($this->operador)
            ->post(route('socios.store'), $this->datosValidos())
            ->assertSessionHasErrors('dni');
    }

    public function test_dni_debe_tener_ocho_digitos(): void
    {
        $this->actingAs($this->operador)
            ->post(route('socios.store'), $this->datosValidos(['dni' => '1234567']))
            ->assertSessionHasErrors('dni');
    }

    public function test_imagen_del_dni_debe_ser_jpg_y_menor_a_5mb(): void
    {
        $this->actingAs($this->operador)
            ->post(route('socios.store'), $this->datosValidos([
                'dni_frente' => UploadedFile::fake()->create('frente.png', 200, 'image/png'),
                'dni_dorso' => UploadedFile::fake()->create('dorso.jpg', 6000, 'image/jpeg'),
            ]))
            ->assertSessionHasErrors(['dni_frente', 'dni_dorso']);

        $this->assertDatabaseCount('socios', 0);
    }

    public function test_edicion_permite_conservar_el_mismo_dni(): void
    {
        $socio = Socio::factory()->create(['dni' => '40123456']);

        $datos = $this->datosValidos(['apellido' => 'Modificado']);
        unset($datos['dni_frente'], $datos['dni_dorso']);

        $this->actingAs($this->operador)
            ->put(route('socios.update', $socio), $datos)
            ->assertRedirect(route('socios.index'));

        $this->assertSame('Modificado', $socio->fresh()->apellido);
    }

    public function test_no_se_puede_dar_de_baja_un_socio_con_prestamos_activos(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->for($socio)->create();

        $this->actingAs($this->operador)
            ->from(route('socios.index'))
            ->delete(route('socios.destroy', $socio), ['motivo' => 'Egresado'])
            ->assertRedirect(route('socios.index'))
            ->assertSessionHasErrors('regla');

        $this->assertTrue($socio->fresh()->activo);
        $this->assertDatabaseCount('auditoria_bajas', 0);
    }

    public function test_baja_logica_registra_auditoria(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->for($socio)->devuelto()->create();

        $this->actingAs($this->operador)
            ->delete(route('socios.destroy', $socio), ['motivo' => 'Egresado'])
            ->assertRedirect(route('socios.index'))
            ->assertSessionHas('success');

        $this->assertFalse($socio->fresh()->activo);
        $this->assertDatabaseHas('socios', ['id_socio' => $socio->id_socio]);
        $this->assertDatabaseHas('auditoria_bajas', [
            'tabla_afectada' => 'socios',
            'id_registro' => $socio->id_socio,
            'id_usuario' => $this->operador->id_usuario,
            'motivo' => 'Egresado',
        ]);
    }

    public function test_baja_requiere_motivo(): void
    {
        $socio = Socio::factory()->create();

        $this->actingAs($this->operador)
            ->delete(route('socios.destroy', $socio), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->assertTrue($socio->fresh()->activo);
    }
}
