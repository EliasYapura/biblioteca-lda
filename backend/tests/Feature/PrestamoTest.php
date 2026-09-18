<?php

namespace Tests\Feature;

use App\Models\AuditoriaSancion;
use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PrestamoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operador = Usuario::factory()->operador()->create();
    }

    private function prestar(Socio $socio, Ejemplar $ejemplar, string $tipo = 'normal')
    {
        return $this->actingAs($this->operador)
            ->from(route('prestamos.create'))
            ->post(route('prestamos.store'), [
                'id_socio' => $socio->id_socio,
                'id_ejemplar' => $ejemplar->id_ejemplar,
                'tipo' => $tipo,
            ]);
    }

    // ====================================
    // ALTA
    // ====================================

    public function test_registra_prestamo_con_vencimiento_a_siete_dias_habiles(): void
    {
        $this->travelTo(Carbon::parse('2026-09-18 10:00')); // viernes

        $socio = Socio::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        $this->prestar($socio, $ejemplar)->assertSessionHasNoErrors();

        $prestamo = Prestamo::firstOrFail();
        $this->assertSame('2026-09-29 18:00', $prestamo->fecha_vencimiento->format('Y-m-d H:i'));
        $this->assertSame('activo', $prestamo->estado);
        $this->assertSame('prestado', $ejemplar->fresh()->estado);
    }

    public function test_prestamo_en_sala_marca_el_ejemplar_en_sala(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->prestar(Socio::factory()->create(), $ejemplar, 'sala');

        $this->assertSame('en_sala', $ejemplar->fresh()->estado);
    }

    public function test_limite_de_tres_prestamos_simultaneos(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->count(3)->for($socio)->create();
        $cuarto = Ejemplar::factory()->create();

        $this->prestar($socio, $cuarto)
            ->assertRedirect(route('prestamos.create'))
            ->assertSessionHasErrors('regla');

        $this->assertSame(3, $socio->prestamos()->count());
        $this->assertSame('disponible', $cuarto->fresh()->estado);
    }

    public function test_con_dos_prestamos_activos_puede_pedir_el_tercero(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->count(2)->for($socio)->create();
        Prestamo::factory()->count(2)->for($socio)->devuelto()->create();

        $this->prestar($socio, Ejemplar::factory()->create())->assertSessionHasNoErrors();

        $this->assertSame(3, $socio->cantidadPrestamosActivos());
    }

    public function test_socio_sancionado_no_puede_pedir_prestamos(): void
    {
        $this->prestar(Socio::factory()->sancionado()->create(), Ejemplar::factory()->create())
            ->assertSessionHasErrors('regla');

        $this->assertDatabaseCount('prestamos', 0);
    }

    public function test_socio_con_prestamos_vencidos_no_puede_pedir_prestamos(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->for($socio)->vencido()->create();

        $this->prestar($socio, Ejemplar::factory()->create())->assertSessionHasErrors('regla');

        $this->assertSame(1, $socio->prestamos()->count());
    }

    public function test_no_se_presta_un_ejemplar_no_disponible(): void
    {
        $prestado = Prestamo::factory()->create()->ejemplar;
        $reservado = Ejemplar::factory()->estado('reservado')->create();

        $this->prestar(Socio::factory()->create(), $prestado)->assertSessionHasErrors('regla');
        $this->prestar(Socio::factory()->create(), $reservado)->assertSessionHasErrors('regla');

        $this->assertDatabaseCount('prestamos', 1);
    }

    // ====================================
    // DEVOLUCIÓN
    // ====================================

    public function test_devolucion_en_termino_libera_el_ejemplar_sin_sancionar(): void
    {
        $prestamo = Prestamo::factory()->create();

        $this->actingAs($this->operador)
            ->post(route('prestamos.devolver', $prestamo), ['observacion' => 'Buen estado'])
            ->assertRedirect(route('prestamos.index'))
            ->assertSessionHas('success');

        $prestamo->refresh();
        $this->assertSame('devuelto', $prestamo->estado);
        $this->assertSame('Buen estado', $prestamo->observacion_devolucion);
        $this->assertNotNull($prestamo->fecha_devolucion);
        $this->assertSame('disponible', $prestamo->ejemplar->estado);
        $this->assertFalse($prestamo->socio->sancionado);
    }

    public function test_devolucion_fuera_de_termino_sanciona_al_socio(): void
    {
        $prestamo = Prestamo::factory()->vencido()->create();

        $this->actingAs($this->operador)
            ->post(route('prestamos.devolver', $prestamo), ['observacion' => ''])
            ->assertSessionHas('warning');

        $this->assertTrue($prestamo->socio->fresh()->sancionado);
        $this->assertDatabaseHas('auditoria_sanciones', [
            'id_socio' => $prestamo->id_socio,
            'id_usuario' => $this->operador->id_usuario,
            'accion' => AuditoriaSancion::ACCION_APLICADA,
        ]);
    }

    public function test_no_se_devuelve_dos_veces(): void
    {
        $prestamo = Prestamo::factory()->devuelto()->create();

        $this->actingAs($this->operador)
            ->post(route('prestamos.devolver', $prestamo))
            ->assertSessionHasErrors('regla');
    }

    // ====================================
    // RENOVACIÓN
    // ====================================

    public function test_renovacion_extiende_siete_dias_habiles_desde_hoy(): void
    {
        $this->travelTo(Carbon::parse('2026-09-14 10:00')); // lunes
        $prestamo = Prestamo::factory()->create();

        $this->travelTo(Carbon::parse('2026-09-21 09:00')); // lunes siguiente, antes del vencimiento

        $this->actingAs($this->operador)
            ->post(route('prestamos.renovar', $prestamo))
            ->assertRedirect(route('prestamos.show', $prestamo));

        $prestamo->refresh();
        $this->assertTrue($prestamo->renovado);
        $this->assertSame('2026-09-30 18:00', $prestamo->fecha_vencimiento->format('Y-m-d H:i'));
    }

    public function test_solo_se_permite_una_renovacion(): void
    {
        $prestamo = Prestamo::factory()->create();

        $this->actingAs($this->operador)->post(route('prestamos.renovar', $prestamo))->assertSessionHasNoErrors();
        $vencimiento = $prestamo->fresh()->fecha_vencimiento;

        $this->actingAs($this->operador)
            ->post(route('prestamos.renovar', $prestamo))
            ->assertSessionHasErrors('regla');

        $this->assertEquals($vencimiento, $prestamo->fresh()->fecha_vencimiento);
    }

    public function test_no_se_renueva_un_prestamo_vencido(): void
    {
        $prestamo = Prestamo::factory()->vencido()->create();

        $this->actingAs($this->operador)
            ->post(route('prestamos.renovar', $prestamo))
            ->assertSessionHasErrors('regla');

        $this->assertFalse($prestamo->fresh()->renovado);
    }

    public function test_se_puede_renovar_el_mismo_dia_del_vencimiento_antes_de_las_18(): void
    {
        $this->travelTo(Carbon::parse('2026-09-14 10:00'));
        $prestamo = Prestamo::factory()->create(); // vence 2026-09-23 18:00

        $this->travelTo(Carbon::parse('2026-09-23 17:30'));

        $this->assertTrue($prestamo->fresh()->puedeRenovarse());
    }

    // ====================================
    // VISTAS
    // ====================================

    public function test_listados_y_pantallas_se_muestran(): void
    {
        $activo = Prestamo::factory()->create();
        $vencido = Prestamo::factory()->vencido()->create();

        $this->actingAs($this->operador)->get(route('prestamos.index'))->assertOk()->assertSee($activo->ejemplar->codigo_ejemplar);
        $this->actingAs($this->operador)->get(route('prestamos.index', ['filtro' => 'vencidos']))
            ->assertOk()->assertSee('VENCIDO')->assertDontSee($activo->ejemplar->codigo_ejemplar);
        $this->actingAs($this->operador)->get(route('prestamos.create'))->assertOk();
        $this->actingAs($this->operador)->get(route('prestamos.show', $activo))->assertOk();
        $this->actingAs($this->operador)->get(route('prestamos.devolucion', $vencido))->assertOk()->assertSee('PRÉSTAMO VENCIDO');
    }

    public function test_busqueda_de_socios_y_libros_devuelve_json(): void
    {
        $socio = Socio::factory()->create(['apellido' => 'Castro']);
        Prestamo::factory()->for($socio)->create();
        $ejemplar = Ejemplar::factory()->create(['codigo_ejemplar' => 'COD-001']);
        $ejemplar->libro->update(['titulo' => 'Estructuras de Datos']);

        $this->actingAs($this->operador)->getJson(route('buscar.socios', ['q' => 'Cas']))
            ->assertOk()
            ->assertJsonFragment(['apellido' => 'Castro', 'prestamos_activos' => 1]);

        $this->actingAs($this->operador)->getJson(route('buscar.socios', ['q' => 'Ca']))->assertExactJson([]);

        $this->actingAs($this->operador)->getJson(route('buscar.libros', ['q' => 'Estructuras']))
            ->assertOk()
            ->assertJsonFragment(['titulo' => 'Estructuras de Datos', 'ejemplares_disponibles' => 1]);

        $this->actingAs($this->operador)->getJson(route('buscar.ejemplares', $ejemplar->libro))
            ->assertOk()
            ->assertJsonFragment(['codigo_ejemplar' => 'COD-001']);
    }
}
