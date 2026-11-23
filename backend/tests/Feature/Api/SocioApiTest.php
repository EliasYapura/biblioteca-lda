<?php

namespace Tests\Feature\Api;

use App\Models\AuditoriaBaja;
use App\Models\AuditoriaSancion;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Socios y sanciones por la API, para el personal (docs/api-contrato.md, sección 8).
 */
class SocioApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_lista_los_socios_activos_con_busqueda(): void
    {
        Socio::factory()->create(['apellido' => 'Cabrera', 'nombres' => 'Julieta']);
        Socio::factory()->create(['apellido' => 'Figueroa']);
        Socio::factory()->inactivo()->create(['apellido' => 'Cabral']);

        $this->comoPersonal()->getJson('/api/v1/socios?buscar=cab')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.apellido', 'Cabrera')
            ->assertJsonMissingPath('data.0.estado_cuenta.resumen')
            ->assertJsonPath('data.0.prestamos_activos', 0)
            ->assertJsonStructure(['data' => [['dni_cargado' => ['frente', 'dorso']]], 'meta' => ['total']]);
    }

    public function test_filtra_los_socios_que_todavia_no_tienen_usuario(): void
    {
        $libre = Socio::factory()->create(['apellido' => 'Libre']);
        Usuario::factory()->socio(Socio::factory()->create(['apellido' => 'Vinculado']))->create();

        $this->comoPersonal()->getJson('/api/v1/socios?sin_usuario=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_socio', $libre->id_socio);
    }

    public function test_registra_un_socio_con_las_imagenes_del_dni(): void
    {
        $respuesta = $this->comoPersonal()->post('/api/v1/socios', $this->datos(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.dni', '40123456')
            ->assertJsonPath('data.dni_cargado.frente', true)
            ->assertJsonPath('data.dni_cargado.dorso', true);

        $socio = Socio::findOrFail($respuesta->json('data.id_socio'));
        $respuesta->assertHeader('Location', route('api.socios.show', $socio));
        Storage::disk('local')->assertExists($socio->rutaImagenDni('frente'));
        $this->assertStringNotContainsString('dni_frente_imagen', $respuesta->getContent());
    }

    public function test_el_alta_exige_las_imagenes_y_un_dni_unico(): void
    {
        Socio::factory()->create(['dni' => '40123456']);

        $this->comoPersonal()->postJson('/api/v1/socios', $this->datos(['dni_frente' => null, 'dni_dorso' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dni', 'dni_frente', 'dni_dorso'], 'errores');
    }

    public function test_el_dni_tiene_ocho_digitos_y_las_imagenes_son_jpg_de_hasta_5_mb(): void
    {
        $this->comoPersonal()->post('/api/v1/socios', $this->datos([
            'dni' => '1234567',
            'dni_frente' => UploadedFile::fake()->create('frente.png', 200, 'image/png'),
            'dni_dorso' => UploadedFile::fake()->create('dorso.jpg', 6000, 'image/jpeg'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dni', 'dni_frente', 'dni_dorso'], 'errores');

        $this->assertDatabaseCount('socios', 0);
    }

    public function test_la_edicion_conserva_el_mismo_dni(): void
    {
        $socio = Socio::factory()->create(['dni' => '40123456']);

        $this->comoPersonal()->patchJson("/api/v1/socios/{$socio->id_socio}", ['dni' => '40123456', 'apellido' => 'Modificado'])
            ->assertOk()
            ->assertJsonPath('data.apellido', 'Modificado');
    }

    public function test_la_ficha_trae_el_estado_y_el_historial_de_sanciones(): void
    {
        $socio = Socio::factory()->sancionado()->create();
        $personal = Usuario::factory()->operador()->create(['nombre_usuario' => 'operador']);
        AuditoriaSancion::create([
            'id_socio' => $socio->id_socio,
            'id_usuario' => $personal->id_usuario,
            'accion' => AuditoriaSancion::ACCION_APLICADA,
            'motivo' => 'Devolución fuera de término',
        ]);

        $this->como($personal)->getJson("/api/v1/socios/{$socio->id_socio}")
            ->assertOk()
            ->assertJsonPath('data.estado_cuenta.sancionado', true)
            ->assertJsonPath('data.estado_cuenta.resumen.puede_operar', false)
            ->assertJsonPath('data.historial_sanciones.0.accion', AuditoriaSancion::ACCION_APLICADA)
            ->assertJsonPath('data.historial_sanciones.0.usuario', 'operador');
    }

    public function test_modifica_solo_los_campos_que_llegan(): void
    {
        $socio = Socio::factory()->create(['telefono' => '297 000 0000', 'localidad' => 'Pico Truncado']);

        $this->comoPersonal()->patchJson("/api/v1/socios/{$socio->id_socio}", ['telefono' => '297 111 2222'])
            ->assertOk()
            ->assertJsonPath('data.telefono', '297 111 2222')
            ->assertJsonPath('data.localidad', 'Pico Truncado');

        $this->patchJson("/api/v1/socios/{$socio->id_socio}", ['correo' => 'no-es-un-correo'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo'], 'errores');
    }

    public function test_reemplaza_una_imagen_del_dni_y_borra_la_anterior(): void
    {
        $socio = $this->socioConImagenes();
        $anterior = $socio->rutaImagenDni('frente');
        $this->travel(1)->seconds();

        $this->comoPersonal()->post("/api/v1/socios/{$socio->id_socio}/dni", [
            'dni_frente' => UploadedFile::fake()->create('nuevo.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertOk();

        $socio->refresh();
        Storage::disk('local')->assertMissing($anterior);
        Storage::disk('local')->assertExists($socio->rutaImagenDni('frente'));

        $this->post("/api/v1/socios/{$socio->id_socio}/dni", [], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_entrega_la_imagen_del_dni_sin_guardarla_en_cache(): void
    {
        $socio = $this->socioConImagenes();

        $this->comoPersonal()->get("/api/v1/socios/{$socio->id_socio}/dni/frente")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->getJson("/api/v1/socios/{$socio->id_socio}/dni/costado")->assertNotFound();
    }

    public function test_la_baja_registra_el_motivo_y_no_se_repite(): void
    {
        $socio = Socio::factory()->create();

        $this->comoPersonal()->deleteJson("/api/v1/socios/{$socio->id_socio}", ['motivo' => 'Se mudó a otra ciudad'])
            ->assertNoContent();

        $this->assertFalse($socio->fresh()->activo);
        $this->assertSame(1, AuditoriaBaja::where('id_registro', $socio->id_socio)->where('tabla_afectada', 'socios')->count());

        $this->deleteJson("/api/v1/socios/{$socio->id_socio}", ['motivo' => 'Otra vez'])->assertStatus(409);
    }

    public function test_no_se_da_de_baja_a_un_socio_con_prestamos_activos(): void
    {
        $prestamo = Prestamo::factory()->create();

        $this->comoPersonal()->deleteJson("/api/v1/socios/{$prestamo->id_socio}", ['motivo' => 'Pidió la baja'])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio');

        $this->deleteJson("/api/v1/socios/{$prestamo->id_socio}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo'], 'errores');
    }

    public function test_levantar_la_sancion_queda_en_la_auditoria(): void
    {
        $socio = Socio::factory()->sancionado()->create();

        $this->comoPersonal()->deleteJson("/api/v1/socios/{$socio->id_socio}/sancion", ['motivo' => 'Error en la carga de la devolución'])
            ->assertOk()
            ->assertJsonPath('data.estado_cuenta.sancionado', false)
            ->assertJsonPath('data.historial_sanciones.0.accion', AuditoriaSancion::ACCION_LEVANTADA);

        $this->deleteJson("/api/v1/socios/{$socio->id_socio}/sancion", ['motivo' => 'Otra vez sin sanción'])
            ->assertStatus(409);
    }

    public function test_el_administrador_tambien_levanta_sanciones_y_el_motivo_es_obligatorio(): void
    {
        $socio = Socio::factory()->sancionado()->create();
        $this->como(Usuario::factory()->administrador()->create());

        $this->deleteJson("/api/v1/socios/{$socio->id_socio}/sancion", ['motivo' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo'], 'errores');
        $this->assertDatabaseCount('auditoria_sanciones', 0);

        $this->deleteJson("/api/v1/socios/{$socio->id_socio}/sancion", ['motivo' => 'Revisión del caso'])->assertOk();
        $this->assertFalse($socio->fresh()->sancionado);
    }

    public function test_un_socio_no_levanta_su_propia_sancion(): void
    {
        $socio = Socio::factory()->sancionado()->create();

        $this->como(Usuario::factory()->socio($socio)->create())
            ->deleteJson("/api/v1/socios/{$socio->id_socio}/sancion", ['motivo' => 'Me la saco yo'])
            ->assertForbidden();

        $this->assertTrue($socio->fresh()->sancionado);
    }

    public function test_el_socio_no_gestiona_socios(): void
    {
        $usuario = Usuario::factory()->socio()->create();

        $this->como($usuario)->getJson('/api/v1/socios')->assertForbidden()->assertJsonPath('codigo', 'prohibido');
        $this->getJson("/api/v1/socios/{$usuario->id_socio}/dni/frente")->assertForbidden();
    }

    // --- Ayudas -----------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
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

    private function socioConImagenes(): Socio
    {
        $socio = Socio::factory()->create(['dni' => '41222333']);
        foreach (Socio::LADOS_DNI as $lado) {
            $socio->asignarImagenDni($lado, UploadedFile::fake()->create("{$lado}.jpg", 100, 'image/jpeg'));
        }
        $socio->save();

        return $socio;
    }

    private function comoPersonal(): static
    {
        return $this->como(Usuario::factory()->operador()->create());
    }

    private function como(Usuario $usuario): static
    {
        return $this->withToken($usuario->createToken('prueba')->plainTextToken);
    }
}
