<?php

namespace Tests\Feature\Api;

use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Circulación de los libros: protegida, sólo para socios autenticados.
 */
class CirculacionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_token_la_circulacion_no_se_entrega(): void
    {
        $libro = Libro::factory()->create();

        $this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion")
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'no_autenticado');

        $this->getJson("/api/v1/catalogo/circulacion?libros={$libro->id_libro}")->assertUnauthorized();
    }

    public function test_el_socio_ve_los_ejemplares_que_puede_reservar(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'INF-002']);
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'INF-001']);
        Ejemplar::factory()->for($libro)->prestado()->create(['codigo_ejemplar' => 'INF-003']);
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'INF-004', 'activo' => false]);

        $this->comoSocio()
            ->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion")
            ->assertOk()
            ->assertJsonPath('data.total_ejemplares', 3)
            ->assertJsonPath('data.ejemplares_disponibles', 2)
            ->assertJsonPath('data.proxima_devolucion', null)
            ->assertJsonPath('data.ejemplares.0.codigo_ejemplar', 'INF-001')
            ->assertJsonPath('data.ejemplares.1.codigo_ejemplar', 'INF-002')
            ->assertJsonCount(2, 'data.ejemplares');
    }

    public function test_el_personal_tambien_consulta_la_circulacion(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->for($libro)->create();
        $operador = Usuario::factory()->operador()->create();

        $this->withToken($operador->createToken('prueba')->plainTextToken)
            ->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion")
            ->assertOk()
            ->assertJsonPath('data.ejemplares_disponibles', 1);
    }

    public function test_sin_ejemplares_libres_anuncia_la_devolucion_mas_proxima(): void
    {
        $libro = Libro::factory()->create();
        $cercano = now()->addDays(2)->setTime(18, 0);

        $this->prestamoDe($libro, now()->addDays(6)->setTime(18, 0));
        $this->prestamoDe($libro, $cercano);

        $this->comoSocio()
            ->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion")
            ->assertJsonPath('data.ejemplares_disponibles', 0)
            ->assertJsonPath('data.proxima_devolucion', $cercano->toIso8601String());
    }

    public function test_un_prestamo_vencido_no_promete_una_devolucion(): void
    {
        $libro = Libro::factory()->create();
        $this->prestamoDe($libro, now()->subDays(2)->setTime(18, 0));

        $this->comoSocio()
            ->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion")
            ->assertJsonPath('data.ejemplares_disponibles', 0)
            ->assertJsonPath('data.proxima_devolucion', null);
    }

    public function test_con_ejemplares_libres_no_anuncia_devoluciones(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->for($libro)->create();
        $this->prestamoDe($libro, now()->addDays(2)->setTime(18, 0));

        $this->comoSocio()
            ->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion")
            ->assertJsonPath('data.ejemplares_disponibles', 1)
            ->assertJsonPath('data.proxima_devolucion', null);
    }

    public function test_un_libro_dado_de_baja_no_tiene_circulacion(): void
    {
        $libro = Libro::factory()->create(['activo' => false]);

        $this->comoSocio()
            ->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion")
            ->assertNotFound();
    }

    public function test_consulta_varios_libros_a_la_vez_sin_el_detalle_de_ejemplares(): void
    {
        $primero = Libro::factory()->create();
        Ejemplar::factory()->for($primero)->count(2)->create();
        $segundo = Libro::factory()->create();
        Ejemplar::factory()->for($segundo)->prestado()->create();
        $deBaja = Libro::factory()->create(['activo' => false]);

        $respuesta = $this->comoSocio()
            ->getJson("/api/v1/catalogo/circulacion?libros={$primero->id_libro},{$segundo->id_libro},{$deBaja->id_libro},99999")
            ->assertOk()
            ->assertJsonPath("data.{$primero->id_libro}.ejemplares_disponibles", 2)
            ->assertJsonPath("data.{$segundo->id_libro}.ejemplares_disponibles", 0)
            ->assertJsonMissingPath("data.{$deBaja->id_libro}")
            ->assertJsonMissingPath('data.99999');

        $this->assertArrayNotHasKey('ejemplares', $respuesta->json("data.{$primero->id_libro}"));
    }

    public function test_sin_libros_que_existan_responde_un_objeto_vacio(): void
    {
        $this->comoSocio()
            ->getJson('/api/v1/catalogo/circulacion?libros=99999')
            ->assertOk()
            ->assertExactJson(['data' => []]);

        $this->assertSame('{"data":{}}', $this->comoSocio()->getJson('/api/v1/catalogo/circulacion?libros=99999')->getContent());
    }

    public function test_valida_la_lista_de_libros(): void
    {
        $this->comoSocio()->getJson('/api/v1/catalogo/circulacion')->assertUnprocessable();
        $this->comoSocio()->getJson('/api/v1/catalogo/circulacion?libros=1,dos')->assertUnprocessable();

        $muchos = implode(',', range(1, 51));
        $this->comoSocio()
            ->getJson('/api/v1/catalogo/circulacion?libros='.$muchos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids'], 'errores');
    }

    // --- Ayudas -----------------------------------------------------------------

    private function comoSocio(): static
    {
        $usuario = Usuario::factory()->socio()->create();

        return $this->withToken($usuario->createToken('prueba')->plainTextToken);
    }

    private function prestamoDe(Libro $libro, \DateTimeInterface $vencimiento): Prestamo
    {
        return Prestamo::factory()->create([
            'id_ejemplar' => Ejemplar::factory()->for($libro)->prestado(),
            'fecha_retiro' => now()->subDays(5),
            'fecha_vencimiento' => $vencimiento,
        ]);
    }
}
