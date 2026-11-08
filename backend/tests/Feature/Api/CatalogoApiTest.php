<?php

namespace Tests\Feature\Api;

use App\Models\Configuracion;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Catálogo público de la aplicación (RF-03 a RF-06): se consulta sin cuenta y no
 * expone información de circulación.
 */
class CatalogoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_catalogo_se_consulta_sin_iniciar_sesion(): void
    {
        $this->libro(['titulo' => 'Patrones de Diseño']);

        $this->getJson('/api/v1/catalogo/libros')
            ->assertOk()
            ->assertJsonPath('data.0.titulo', 'Patrones de Diseño')
            ->assertJsonStructure([
                'data' => [['id_libro', 'titulo', 'autor', 'disciplina', 'descripcion_breve',
                    'portada_url', 'es_novedad', 'destacado', 'disponible']],
                'links', 'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                'criterios' => ['novedad_dias'],
            ]);
    }

    public function test_los_libros_dados_de_baja_no_figuran(): void
    {
        $this->libro(['titulo' => 'Activo']);
        $this->libro(['titulo' => 'De baja', 'activo' => false]);

        $this->getJson('/api/v1/catalogo/libros')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Activo');
    }

    public function test_el_publico_no_recibe_informacion_de_circulacion(): void
    {
        $libro = $this->libro();
        $ejemplar = Ejemplar::factory()->for($libro)->prestado()->create(['codigo_ejemplar' => 'SECRETO-01']);
        Prestamo::factory()->create(['id_ejemplar' => $ejemplar->id_ejemplar]);

        foreach (['/api/v1/catalogo/libros', "/api/v1/catalogo/libros/{$libro->id_libro}"] as $ruta) {
            $json = $this->getJson($ruta)->assertOk()->getContent();

            foreach (['SECRETO-01', 'proxima_devolucion', 'ejemplares', 'total_ejemplares', 'fecha_vencimiento'] as $protegido) {
                $this->assertStringNotContainsString($protegido, $json, "{$ruta} expone «{$protegido}».");
            }
        }
    }

    public function test_un_token_de_socio_no_cambia_la_respuesta_publica(): void
    {
        $libro = $this->libro();
        Ejemplar::factory()->for($libro)->create();

        $anonima = $this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}")->json();

        $socio = Usuario::factory()->socio()->create();
        $token = $socio->createToken('prueba')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/v1/catalogo/libros/{$libro->id_libro}")
            ->assertExactJson($anonima);
    }

    public function test_informa_si_hay_algun_ejemplar_disponible(): void
    {
        $conLibres = $this->libro(['titulo' => 'A con libres']);
        Ejemplar::factory()->for($conLibres)->create();

        $sinLibres = $this->libro(['titulo' => 'B sin libres']);
        Ejemplar::factory()->for($sinLibres)->prestado()->create();

        $this->getJson('/api/v1/catalogo/libros')
            ->assertJsonPath('data.0.disponible', true)
            ->assertJsonPath('data.1.disponible', false);
    }

    public function test_busca_por_titulo_autor_e_isbn(): void
    {
        $this->libro(['titulo' => 'Redes de Computadoras', 'autor' => 'Tanenbaum', 'isbn' => '978-607-32-0815-4']);
        $this->libro(['titulo' => 'Clean Code', 'autor' => 'Martin', 'isbn' => '978-0132350884']);

        foreach (['redes', 'tanenbaum', '0815'] as $termino) {
            $this->getJson('/api/v1/catalogo/libros?q='.$termino)
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.titulo', 'Redes de Computadoras');
        }
    }

    public function test_filtra_por_disciplina_editorial_y_disponibilidad(): void
    {
        $libre = $this->libro(['titulo' => 'Libre', 'disciplina' => 'Informática', 'editorial' => 'Pearson']);
        Ejemplar::factory()->for($libre)->create();
        $prestado = $this->libro(['titulo' => 'Prestado', 'disciplina' => 'Informática', 'editorial' => 'Pearson']);
        Ejemplar::factory()->for($prestado)->prestado()->create();
        $this->libro(['titulo' => 'Otra disciplina', 'disciplina' => 'Física', 'editorial' => 'Pearson']);

        $this->getJson('/api/v1/catalogo/libros?disciplina=Informática')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/catalogo/libros?editorial=Pearson')->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/catalogo/libros?disciplina=Informática&disponibles=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Libre');
    }

    public function test_las_novedades_siguen_el_plazo_configurado(): void
    {
        $this->libro(['titulo' => 'Reciente', 'fecha_alta' => now()->subDays(5)]);
        $this->libro(['titulo' => 'Antiguo', 'fecha_alta' => now()->subDays(60)]);

        $this->getJson('/api/v1/catalogo/libros?novedades=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Reciente')
            ->assertJsonPath('data.0.es_novedad', true)
            ->assertJsonPath('criterios.novedad_dias', 30);

        Configuracion::guardar(Configuracion::NOVEDAD_DIAS, '90', Usuario::factory()->administrador()->create()->id_usuario);

        $this->getJson('/api/v1/catalogo/libros?novedades=1')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('criterios.novedad_dias', 90);
    }

    public function test_filtra_destacados(): void
    {
        $this->libro(['titulo' => 'Destacado', 'destacado' => true]);
        $this->libro(['titulo' => 'Común']);

        $this->getJson('/api/v1/catalogo/libros?destacados=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Destacado')
            ->assertJsonPath('data.0.destacado', true);
    }

    public function test_ordena_por_titulo_y_por_fecha_de_alta(): void
    {
        $this->libro(['titulo' => 'Beta', 'fecha_alta' => now()->subDays(1)]);
        $this->libro(['titulo' => 'Alfa', 'fecha_alta' => now()->subDays(3)]);
        $this->libro(['titulo' => 'Gamma', 'fecha_alta' => now()->subDays(2)]);

        $titulos = fn (string $orden) => collect($this->getJson('/api/v1/catalogo/libros?orden='.$orden)->json('data'))
            ->pluck('titulo')->all();

        $this->assertSame(['Alfa', 'Beta', 'Gamma'], $titulos('titulo'));
        $this->assertSame(['Gamma', 'Beta', 'Alfa'], $titulos('-titulo'));
        $this->assertSame(['Alfa', 'Gamma', 'Beta'], $titulos('fecha_alta'));
        $this->assertSame(['Beta', 'Gamma', 'Alfa'], $titulos('-fecha_alta'));
    }

    public function test_un_orden_desconocido_es_un_error_de_validacion(): void
    {
        $this->getJson('/api/v1/catalogo/libros?orden=precio')
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'validacion')
            ->assertJsonValidationErrors(['orden'], 'errores');
    }

    public function test_el_paginado_no_repite_ni_saltea_libros_con_el_mismo_titulo(): void
    {
        foreach (range(1, 5) as $i) {
            $this->libro(['titulo' => 'Mismo título']);
        }

        $pagina1 = $this->getJson('/api/v1/catalogo/libros?por_pagina=2&page=1')->json('data');
        $pagina2 = $this->getJson('/api/v1/catalogo/libros?por_pagina=2&page=2')->json('data');
        $pagina3 = $this->getJson('/api/v1/catalogo/libros?por_pagina=2&page=3')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->json('data');

        $ids = collect([...$pagina1, ...$pagina2, ...$pagina3])->pluck('id_libro');

        $this->assertCount(5, $ids->unique());
    }

    public function test_el_paginado_conserva_los_filtros_en_los_enlaces(): void
    {
        foreach (range(1, 3) as $i) {
            $this->libro(['disciplina' => 'Informática']);
        }

        $siguiente = $this->getJson('/api/v1/catalogo/libros?disciplina=Informática&por_pagina=2')->json('links.next');

        $this->assertStringContainsString('disciplina=', $siguiente);
        $this->assertStringContainsString('por_pagina=2', $siguiente);
    }

    public function test_limita_la_cantidad_por_pagina(): void
    {
        $this->getJson('/api/v1/catalogo/libros?por_pagina=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['por_pagina'], 'errores');
    }

    public function test_el_detalle_incluye_la_descripcion_completa(): void
    {
        $descripcion = str_repeat('Una reseña bastante extensa del contenido del libro. ', 10);
        $libro = $this->libro(['descripcion' => $descripcion]);

        $respuesta = $this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}")
            ->assertOk()
            ->assertJsonPath('data.descripcion', $descripcion);

        $breve = $respuesta->json('data.descripcion_breve');
        $this->assertLessThanOrEqual(Libro::LARGO_DESCRIPCION_BREVE + 1, mb_strlen($breve));
        $this->assertStringEndsWith('…', $breve);
    }

    public function test_un_libro_inexistente_o_dado_de_baja_responde_404(): void
    {
        $deBaja = $this->libro(['activo' => false]);

        $this->getJson('/api/v1/catalogo/libros/99999')->assertNotFound()->assertJsonPath('codigo', 'no_encontrado');
        $this->getJson("/api/v1/catalogo/libros/{$deBaja->id_libro}")->assertNotFound();
    }

    public function test_lista_disciplinas_y_editoriales_de_los_libros_activos(): void
    {
        $this->libro(['disciplina' => 'Matemática', 'editorial' => 'Pearson']);
        $this->libro(['disciplina' => 'Informática', 'editorial' => 'Pearson']);
        $this->libro(['disciplina' => 'Física', 'editorial' => 'Oculta', 'activo' => false]);

        $this->getJson('/api/v1/catalogo/disciplinas')->assertExactJson(['data' => ['Informática', 'Matemática']]);
        $this->getJson('/api/v1/catalogo/editoriales')->assertExactJson(['data' => ['Pearson']]);
    }

    public function test_sirve_la_portada_y_no_otros_archivos(): void
    {
        Storage::fake('local');
        $libro = $this->libro();
        $libro->guardarPortada($this->imagenDePrueba('tapa.png'));

        $url = $this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}")->json('data.portada_url');
        $this->assertNotNull($url);

        $this->get($url)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $sinPortada = $this->libro();
        $this->getJson("/api/v1/catalogo/libros/{$sinPortada->id_libro}")->assertJsonPath('data.portada_url', null);
        $this->getJson("/api/v1/catalogo/libros/{$sinPortada->id_libro}/portada")->assertNotFound();
    }

    public function test_una_portada_nueva_cambia_su_direccion(): void
    {
        Storage::fake('local');
        $libro = $this->libro();

        $libro->guardarPortada($this->imagenDePrueba('primera.png'));
        $primera = $this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}")->json('data.portada_url');

        $libro->guardarPortada($this->imagenDePrueba('segunda.png'));
        $segunda = $this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}")->json('data.portada_url');

        $this->assertNotSame($primera, $segunda);
        $this->assertCount(1, Storage::disk('local')->files(Libro::CARPETA_PORTADAS));
    }

    // --- Ayudas -----------------------------------------------------------------

    private function libro(array $atributos = []): Libro
    {
        return Libro::factory()->create($atributos)->fresh();
    }
}
