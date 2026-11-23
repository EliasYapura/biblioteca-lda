<?php

namespace Tests\Feature\Api;

use App\Models\AuditoriaBaja;
use App\Models\Configuracion;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Libros y ejemplares por la API, para el personal (docs/api-contrato.md, sección 7).
 */
class LibroApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_lista_los_libros_activos_con_sus_ejemplares(): void
    {
        $libro = Libro::factory()->create(['titulo' => 'Bases de Datos', 'cantidad_ejemplares' => 2]);
        Ejemplar::factory()->for($libro)->create();
        Ejemplar::factory()->for($libro)->prestado()->create();
        Libro::factory()->create(['titulo' => 'Cálculo']);
        Libro::factory()->create(['titulo' => 'Bases de Datos II', 'activo' => false]);

        $this->comoPersonal()->getJson('/api/v1/libros?buscar=bases')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Bases de Datos')
            ->assertJsonPath('data.0.total_ejemplares', 2)
            ->assertJsonPath('data.0.ejemplares_disponibles', 1)
            ->assertJsonPath('data.0.disponible', true)
            ->assertJsonStructure(['data' => [['descripcion', 'portada_url', 'es_novedad']], 'meta' => ['total']]);
    }

    public function test_filtra_los_libros_con_ejemplares_disponibles(): void
    {
        Ejemplar::factory()->for(Libro::factory()->create(['titulo' => 'Redes I']))->create();
        Ejemplar::factory()->for(Libro::factory()->create(['titulo' => 'Redes II']))->prestado()->create();

        $this->comoPersonal()->getJson('/api/v1/libros?buscar=redes&disponibles=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Redes I');

        $this->getJson('/api/v1/libros?buscar=redes')->assertJsonCount(2, 'data');
    }

    public function test_registra_un_libro_con_sus_ejemplares_y_la_portada(): void
    {
        $respuesta = $this->comoPersonal()->post('/api/v1/libros', $this->datos([
            'portada' => $this->imagenDePrueba('tapa.png'),
        ]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.total_ejemplares', 3)
            ->assertJsonPath('data.ejemplares_disponibles', 3)
            ->assertJsonPath('data.destacado', true)
            ->assertJsonPath('meta.isbn_existente', false)
            ->assertJsonPath('meta.ejemplares_agregados', 3);

        $libro = Libro::findOrFail($respuesta->json('data.id_libro'));
        $respuesta->assertHeader('Location', route('api.libros.show', $libro));
        $this->assertNotNull($respuesta->json('data.portada_url'));
        Storage::disk('local')->assertExists($libro->rutaPortada());
        $this->assertSame(['9789871234567-001', '9789871234567-002', '9789871234567-003'],
            $libro->ejemplares()->orderBy('codigo_ejemplar')->pluck('codigo_ejemplar')->all());
    }

    public function test_un_isbn_existente_suma_ejemplares_sin_pisar_los_datos(): void
    {
        $libro = Libro::factory()->create(['isbn' => '9789871234567', 'titulo' => 'Título original']);
        $libro->agregarEjemplar(['codigo_ejemplar' => 'ORIG-1', 'observacion' => 'Nuevo ingreso']);

        $this->comoPersonal()->postJson('/api/v1/libros', $this->datos(['cantidad_ejemplares' => 2]))
            ->assertOk()
            ->assertJsonPath('data.id_libro', $libro->id_libro)
            ->assertJsonPath('data.titulo', 'Título original')
            ->assertJsonPath('data.total_ejemplares', 3)
            ->assertJsonPath('meta.isbn_existente', true);
    }

    public function test_el_alta_valida_los_datos_y_rechaza_un_svg(): void
    {
        $svg = UploadedFile::fake()->createWithContent('tapa.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $this->comoPersonal()->post('/api/v1/libros', $this->datos([
            'titulo' => '',
            'disciplina' => 'Astrología',
            'cantidad_ejemplares' => 0,
            'portada' => $svg,
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['titulo', 'disciplina', 'cantidad_ejemplares', 'portada'], 'errores');
    }

    public function test_sin_destacado_ni_descripcion_el_alta_los_deja_vacios(): void
    {
        $this->comoPersonal()->post('/api/v1/libros', $this->datos(['descripcion' => '   ', 'destacado' => null]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.destacado', false)
            ->assertJsonPath('data.descripcion', null)
            ->assertJsonPath('data.portada_url', null);
    }

    public function test_rechaza_un_archivo_de_texto_disfrazado_de_portada(): void
    {
        $disfrazado = UploadedFile::fake()->createWithContent('tapa.jpg', 'esto no es una imagen');

        $this->comoPersonal()->post('/api/v1/libros', $this->datos(['portada' => $disfrazado]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['portada'], 'errores');

        $this->assertDatabaseCount('libros', 0);
    }

    public function test_un_isbn_existente_no_pisa_los_datos_del_catalogo(): void
    {
        $libro = Libro::factory()->create(['isbn' => '9789871234567', 'descripcion' => 'Original', 'destacado' => false]);

        $this->comoPersonal()->post('/api/v1/libros', $this->datos([
            'descripcion' => 'Otra',
            'destacado' => true,
            'portada' => $this->imagenDePrueba(),
        ]), ['Accept' => 'application/json'])->assertOk();

        $libro->refresh();
        $this->assertSame('Original', $libro->descripcion);
        $this->assertFalse($libro->destacado);
        $this->assertNull($libro->portada);
        $this->assertSame([], Storage::disk('local')->files(Libro::CARPETA_PORTADAS));
    }

    public function test_la_ficha_trae_el_plazo_de_novedad_y_si_esta_activo(): void
    {
        $libro = Libro::factory()->create(['activo' => false]);
        Ejemplar::factory()->for($libro)->create();

        $this->comoPersonal()->getJson("/api/v1/libros/{$libro->id_libro}")
            ->assertOk()
            ->assertJsonPath('data.activo', false)
            ->assertJsonPath('criterios.novedad_dias', Configuracion::diasDeNovedad());

        $this->getJson("/api/v1/libros/{$libro->id_libro}/ejemplares")
            ->assertJsonStructure(['data' => [['fecha_alta']]]);
    }

    public function test_modifica_solo_los_campos_que_llegan(): void
    {
        $libro = Libro::factory()->create(['destacado' => true, 'descripcion' => 'Un clásico.', 'autor' => 'Date']);
        $otro = Libro::factory()->create();

        $this->comoPersonal()->patchJson("/api/v1/libros/{$libro->id_libro}", ['autor' => 'C. J. Date'])
            ->assertOk()
            ->assertJsonPath('data.autor', 'C. J. Date')
            ->assertJsonPath('data.destacado', true)
            ->assertJsonPath('data.descripcion', 'Un clásico.');

        // Desmarcar "destacado" se envía como false: en un PATCH, ausente es "sin cambios".
        $this->patchJson("/api/v1/libros/{$libro->id_libro}", ['destacado' => false])
            ->assertOk()
            ->assertJsonPath('data.destacado', false);

        $this->patchJson("/api/v1/libros/{$libro->id_libro}", ['isbn' => $otro->isbn, 'titulo' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['isbn', 'titulo'], 'errores');
    }

    public function test_sube_reemplaza_y_quita_la_portada(): void
    {
        $libro = Libro::factory()->create();

        $this->comoPersonal()->post("/api/v1/libros/{$libro->id_libro}/portada", [
            'portada' => $this->imagenDePrueba('primera.png'),
        ], ['Accept' => 'application/json'])->assertOk();
        $primera = $libro->fresh()->rutaPortada();

        $this->post("/api/v1/libros/{$libro->id_libro}/portada", [
            'portada' => $this->imagenDePrueba('segunda.png'),
        ], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertMissing($primera);
        $segunda = $libro->fresh()->rutaPortada();

        $this->deleteJson("/api/v1/libros/{$libro->id_libro}/portada")->assertNoContent();
        Storage::disk('local')->assertMissing($segunda);
        $this->assertNull($libro->fresh()->portada);

        $this->post("/api/v1/libros/{$libro->id_libro}/portada", [], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['portada'], 'errores');
    }

    public function test_la_baja_registra_el_motivo_y_no_se_repite(): void
    {
        $libro = Libro::factory()->create();

        $this->comoPersonal()->deleteJson("/api/v1/libros/{$libro->id_libro}", ['motivo' => 'Ejemplares deteriorados'])
            ->assertNoContent();

        $this->assertFalse($libro->fresh()->activo);
        $this->assertSame(1, AuditoriaBaja::where('tabla_afectada', 'libros')->where('id_registro', $libro->id_libro)->count());

        $this->deleteJson("/api/v1/libros/{$libro->id_libro}", ['motivo' => 'Otra vez'])->assertStatus(409);
    }

    public function test_no_se_da_de_baja_un_libro_con_ejemplares_prestados(): void
    {
        $ejemplar = Ejemplar::factory()->prestado()->create();

        $this->comoPersonal()->deleteJson("/api/v1/libros/{$ejemplar->id_libro}", ['motivo' => 'Retiro del catálogo'])
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio');

        $this->deleteJson("/api/v1/libros/{$ejemplar->id_libro}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo'], 'errores');
    }

    public function test_lista_los_ejemplares_activos_del_libro_por_estado(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'A-2']);
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'A-1']);
        Ejemplar::factory()->for($libro)->prestado()->create(['codigo_ejemplar' => 'A-3']);
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'A-4', 'activo' => false, 'estado' => Ejemplar::ESTADO_BAJA]);
        Ejemplar::factory()->create(['codigo_ejemplar' => 'OTRO-1']);

        $this->comoPersonal()->getJson("/api/v1/libros/{$libro->id_libro}/ejemplares")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.codigo_ejemplar', 'A-1')
            ->assertJsonStructure(['data' => [['id_ejemplar', 'id_libro', 'codigo_ejemplar', 'estado', 'observacion']]]);

        $this->getJson("/api/v1/libros/{$libro->id_libro}/ejemplares?estado=disponible")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/v1/libros/{$libro->id_libro}/ejemplares?estado=baja")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estado'], 'errores');
    }

    public function test_agrega_un_ejemplar_con_codigo_unico_y_actualiza_la_cantidad(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->create(['codigo_ejemplar' => 'REPETIDO']);

        $this->comoPersonal()->postJson("/api/v1/libros/{$libro->id_libro}/ejemplares", [
            'codigo_ejemplar' => 'INF-001-01',
            'observacion' => 'Donación',
        ])
            ->assertCreated()
            ->assertJsonPath('data.id_libro', $libro->id_libro)
            ->assertJsonPath('data.estado', Ejemplar::ESTADO_DISPONIBLE);

        $this->assertSame(1, $libro->fresh()->cantidad_ejemplares);

        $this->postJson("/api/v1/libros/{$libro->id_libro}/ejemplares", ['codigo_ejemplar' => 'REPETIDO'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['codigo_ejemplar', 'observacion'], 'errores');
    }

    public function test_modifica_la_observacion_de_un_ejemplar(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->comoPersonal()->patchJson("/api/v1/ejemplares/{$ejemplar->id_ejemplar}", ['observacion' => 'Tapa dañada'])
            ->assertOk()
            ->assertJsonPath('data.observacion', 'Tapa dañada');
    }

    public function test_la_baja_de_un_ejemplar_actualiza_la_cantidad_y_respeta_las_reservas(): void
    {
        $libro = Libro::factory()->create();
        $ejemplar = $libro->agregarEjemplar(['codigo_ejemplar' => 'B-1', 'observacion' => 'Nuevo ingreso']);
        $reservado = Reserva::factory()->create()->ejemplar;
        $prestado = Prestamo::factory()->create()->ejemplar;

        $this->comoPersonal()->deleteJson("/api/v1/ejemplares/{$ejemplar->id_ejemplar}", ['motivo' => 'Extraviado'])
            ->assertNoContent();

        $this->assertSame(0, $libro->fresh()->cantidad_ejemplares);
        $this->assertSame(Ejemplar::ESTADO_BAJA, $ejemplar->fresh()->estado);
        $this->deleteJson("/api/v1/ejemplares/{$ejemplar->id_ejemplar}", ['motivo' => 'Otra vez'])->assertStatus(409);

        foreach ([$reservado, $prestado] as $ocupado) {
            $this->deleteJson("/api/v1/ejemplares/{$ocupado->id_ejemplar}", ['motivo' => 'Extraviado'])
                ->assertStatus(409)
                ->assertJsonPath('codigo', 'regla_negocio');
            $this->assertTrue($ocupado->fresh()->activo);
        }
    }

    public function test_el_socio_no_gestiona_libros(): void
    {
        $usuario = Usuario::factory()->socio()->create();
        $libro = Libro::factory()->create();

        $this->como($usuario)->getJson('/api/v1/libros')->assertForbidden()->assertJsonPath('codigo', 'prohibido');
        $this->getJson("/api/v1/libros/{$libro->id_libro}/ejemplares")->assertForbidden();
        $this->deleteJson("/api/v1/libros/{$libro->id_libro}", ['motivo' => 'Prueba'])->assertForbidden();
        $this->assertTrue($libro->fresh()->activo);
    }

    // --- Ayudas -----------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Fundamentos de Bases de Datos',
            'isbn' => '9789871234567',
            'autor' => 'Silberschatz, Abraham',
            'edicion' => '6ta Edición',
            'editorial' => 'McGraw-Hill',
            'disciplina' => 'Informática',
            'cantidad_ejemplares' => 3,
            'descripcion' => 'Modelo relacional, SQL y diseño de bases de datos.',
            'destacado' => true,
        ], $cambios);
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
