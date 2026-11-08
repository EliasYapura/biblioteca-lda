<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\Libro;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Datos del catálogo de la aplicación que el personal administra desde el sistema
 * web: descripción, portada, destacado y plazo de novedad.
 */
class LibroCatalogoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->operador = Usuario::factory()->operador()->create();
    }

    public function test_el_alta_guarda_descripcion_destacado_y_portada(): void
    {
        $this->actingAs($this->operador)
            ->post(route('libros.store'), $this->datos([
                'descripcion' => 'Catálogo de patrones de diseño orientado a objetos.',
                'destacado' => '1',
                'portada' => $this->imagenDePrueba('tapa.png'),
            ]))
            ->assertRedirect(route('libros.index'));

        $libro = Libro::firstOrFail();

        $this->assertSame('Catálogo de patrones de diseño orientado a objetos.', $libro->descripcion);
        $this->assertTrue($libro->destacado);
        $this->assertNotNull($libro->portada);
        Storage::disk('local')->assertExists($libro->rutaPortada());
    }

    public function test_sin_marcar_destacado_y_sin_descripcion_quedan_vacios(): void
    {
        $this->actingAs($this->operador)->post(route('libros.store'), $this->datos(['descripcion' => '   ']));

        $libro = Libro::firstOrFail();

        $this->assertFalse($libro->destacado);
        $this->assertNull($libro->descripcion);
        $this->assertNull($libro->portada);
    }

    public function test_la_portada_debe_ser_una_imagen_admitida(): void
    {
        $svg = UploadedFile::fake()->createWithContent('tapa.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $disfrazado = UploadedFile::fake()->createWithContent('tapa.jpg', 'esto no es una imagen');

        foreach ([$svg, $disfrazado] as $archivo) {
            $this->actingAs($this->operador)
                ->post(route('libros.store'), $this->datos(['portada' => $archivo]))
                ->assertSessionHasErrors('portada');
        }

        $this->assertDatabaseCount('libros', 0);
    }

    public function test_si_el_isbn_ya_existe_no_se_pisan_los_datos_del_catalogo(): void
    {
        $this->actingAs($this->operador)->post(route('libros.store'), $this->datos(['descripcion' => 'Original']));

        $this->actingAs($this->operador)->post(route('libros.store'), $this->datos([
            'descripcion' => 'Otra',
            'destacado' => '1',
            'portada' => $this->imagenDePrueba(),
        ]));

        $libro = Libro::firstOrFail();

        $this->assertSame('Original', $libro->descripcion);
        $this->assertFalse($libro->destacado);
        $this->assertNull($libro->portada);
        $this->assertSame([], Storage::disk('local')->files(Libro::CARPETA_PORTADAS));
    }

    public function test_editar_reemplaza_la_portada_y_borra_la_anterior(): void
    {
        $libro = Libro::factory()->create();
        $libro->guardarPortada($this->imagenDePrueba('primera.png'));
        $anterior = $libro->rutaPortada();

        $this->actingAs($this->operador)
            ->put(route('libros.update', $libro), $this->datos(['isbn' => $libro->isbn, 'portada' => $this->imagenDePrueba('segunda.png')]))
            ->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($anterior);
        Storage::disk('local')->assertExists($libro->fresh()->rutaPortada());
    }

    public function test_editar_puede_quitar_la_portada(): void
    {
        $libro = Libro::factory()->create();
        $libro->guardarPortada($this->imagenDePrueba());
        $ruta = $libro->rutaPortada();

        $this->actingAs($this->operador)
            ->put(route('libros.update', $libro), $this->datos(['isbn' => $libro->isbn, 'quitar_portada' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertNull($libro->fresh()->portada);
        Storage::disk('local')->assertMissing($ruta);
    }

    public function test_editar_sin_tocar_la_portada_la_conserva(): void
    {
        $libro = Libro::factory()->create(['destacado' => true]);
        $libro->guardarPortada($this->imagenDePrueba());
        $portada = $libro->portada;

        // Se desmarca "destacado": la casilla no se envía.
        $this->actingAs($this->operador)
            ->put(route('libros.update', $libro), $this->datos(['isbn' => $libro->isbn]))
            ->assertSessionHasNoErrors();

        $libro->refresh();
        $this->assertSame($portada, $libro->portada);
        $this->assertFalse($libro->destacado);
    }

    public function test_el_detalle_muestra_los_datos_del_catalogo(): void
    {
        $libro = Libro::factory()->create(['descripcion' => 'Reseña visible', 'destacado' => true, 'fecha_alta' => now()]);

        $this->actingAs($this->operador)
            ->get(route('libros.show', $libro))
            ->assertOk()
            ->assertSee('Reseña visible')
            ->assertSee('Destacado')
            ->assertSee('Novedad');
    }

    public function test_el_administrador_configura_el_plazo_de_novedad(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create())
            ->put(route('configuracion.update'), ['suspension_dias' => 30, 'novedad_dias' => 15])
            ->assertSessionHasNoErrors();

        $this->assertSame(15, Configuracion::diasDeNovedad());
    }

    public function test_el_plazo_de_novedad_tiene_limites(): void
    {
        $administrador = Usuario::factory()->administrador()->create();

        foreach ([0, 400] as $dias) {
            $this->actingAs($administrador)
                ->put(route('configuracion.update'), ['suspension_dias' => 30, 'novedad_dias' => $dias])
                ->assertSessionHasErrors('novedad_dias');
        }

        $this->assertSame(30, Configuracion::diasDeNovedad());
    }

    private function datos(array $cambios = []): array
    {
        return [
            'titulo' => 'Patrones de Diseño',
            'isbn' => '978-844-81-0644-7',
            'autor' => 'Erich Gamma et al.',
            'edicion' => '1ra Edición',
            'editorial' => 'Addison-Wesley',
            'disciplina' => 'Informática',
            'cantidad_ejemplares' => 1,
            ...$cambios,
        ];
    }
}
