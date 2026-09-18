<?php

namespace Tests\Feature;

use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibroEjemplarTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operador = Usuario::factory()->operador()->create();
    }

    private function datosLibro(array $cambios = []): array
    {
        return array_merge([
            'titulo' => 'Patrones de Diseño',
            'isbn' => '978-844-81-0644-7',
            'autor' => 'Erich Gamma et al.',
            'edicion' => '1ra Edición',
            'editorial' => 'Addison-Wesley',
            'disciplina' => 'Informática',
            'cantidad_ejemplares' => 3,
        ], $cambios);
    }

    public function test_alta_de_libro_crea_sus_ejemplares(): void
    {
        $this->actingAs($this->operador)
            ->post(route('libros.store'), $this->datosLibro())
            ->assertRedirect(route('libros.index'));

        $libro = Libro::where('isbn', '978-844-81-0644-7')->firstOrFail();

        $this->assertSame(3, $libro->cantidad_ejemplares);
        $this->assertEqualsCanonicalizing(
            ['978-844-81-0644-7-001', '978-844-81-0644-7-002', '978-844-81-0644-7-003'],
            $libro->ejemplares->pluck('codigo_ejemplar')->all()
        );
        $this->assertTrue($libro->ejemplares->every(fn ($e) => $e->estado === 'disponible'));
    }

    public function test_isbn_existente_incrementa_stock_en_lugar_de_duplicar(): void
    {
        $this->actingAs($this->operador)->post(route('libros.store'), $this->datosLibro());
        $this->actingAs($this->operador)->post(route('libros.store'), $this->datosLibro(['cantidad_ejemplares' => 2]));

        $this->assertDatabaseCount('libros', 1);
        $this->assertSame(5, Libro::first()->cantidad_ejemplares);
        $this->assertDatabaseCount('ejemplares', 5);
    }

    public function test_edicion_rechaza_isbn_de_otro_libro(): void
    {
        Libro::factory()->create(['isbn' => '111']);
        $libro = Libro::factory()->create(['isbn' => '222']);

        $datos = $this->datosLibro(['isbn' => '111']);
        unset($datos['cantidad_ejemplares']);

        $this->actingAs($this->operador)
            ->put(route('libros.update', $libro), $datos)
            ->assertSessionHasErrors('isbn');
    }

    public function test_no_se_da_de_baja_libro_con_ejemplares_prestados(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->for($libro)->prestado()->create();

        $this->actingAs($this->operador)
            ->delete(route('libros.destroy', $libro), ['motivo' => 'Obsoleto'])
            ->assertSessionHasErrors('regla');

        $this->assertTrue($libro->fresh()->activo);
    }

    public function test_baja_de_libro_registra_auditoria(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->for($libro)->create();

        $this->actingAs($this->operador)
            ->delete(route('libros.destroy', $libro), ['motivo' => 'Obsoleto'])
            ->assertSessionHas('success');

        $this->assertFalse($libro->fresh()->activo);
        $this->assertDatabaseHas('auditoria_bajas', ['tabla_afectada' => 'libros', 'id_registro' => $libro->id_libro]);
    }

    public function test_alta_de_ejemplar_con_codigo_unico_actualiza_cantidad(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'DUP-1']);
        $libro->sincronizarCantidad();

        $this->actingAs($this->operador)
            ->post(route('libros.ejemplares.store', $libro), ['codigo_ejemplar' => 'DUP-1', 'observacion' => 'Nuevo'])
            ->assertSessionHasErrors('codigo_ejemplar');

        $this->actingAs($this->operador)
            ->post(route('libros.ejemplares.store', $libro), ['codigo_ejemplar' => 'NUEVO-2', 'observacion' => 'Nuevo'])
            ->assertRedirect(route('libros.ejemplares.index', $libro));

        $this->assertSame(2, $libro->fresh()->cantidad_ejemplares);
    }

    public function test_no_se_da_de_baja_ejemplar_prestado_o_reservado(): void
    {
        $prestamo = Prestamo::factory()->create();
        $reserva = Reserva::factory()->create();

        foreach ([$prestamo->ejemplar, $reserva->ejemplar] as $ejemplar) {
            $this->actingAs($this->operador)
                ->delete(route('ejemplares.destroy', $ejemplar), ['motivo' => 'Deteriorado'])
                ->assertSessionHasErrors('regla');

            $this->assertTrue($ejemplar->fresh()->activo);
        }
    }

    public function test_baja_de_ejemplar_es_logica_y_descuenta_stock(): void
    {
        $libro = Libro::factory()->create();
        $ejemplares = Ejemplar::factory()->count(2)->for($libro)->create();
        $libro->sincronizarCantidad();

        $this->actingAs($this->operador)
            ->delete(route('ejemplares.destroy', $ejemplares[0]), ['motivo' => 'Deteriorado'])
            ->assertRedirect(route('libros.ejemplares.index', $libro));

        $baja = $ejemplares[0]->fresh();
        $this->assertFalse($baja->activo);
        $this->assertSame('baja', $baja->estado);
        $this->assertSame(1, $libro->fresh()->cantidad_ejemplares);
        $this->assertDatabaseHas('auditoria_bajas', ['tabla_afectada' => 'ejemplares', 'id_registro' => $baja->id_ejemplar]);
    }

    public function test_listado_y_detalle_muestran_disponibilidad(): void
    {
        $libro = Libro::factory()->create(['titulo' => 'Redes de Computadoras']);
        Ejemplar::factory()->for($libro)->create(['codigo_ejemplar' => 'RED-001']);
        Ejemplar::factory()->for($libro)->prestado()->create(['codigo_ejemplar' => 'RED-002']);

        $this->actingAs($this->operador)->get(route('libros.index'))->assertOk()->assertSee('Redes de Computadoras');
        $this->actingAs($this->operador)->get(route('libros.show', $libro))->assertOk()->assertSee('RED-001')->assertDontSee('RED-002');
        $this->actingAs($this->operador)->get(route('libros.ejemplares.index', $libro))->assertOk()->assertSee('RED-002');
    }
}
