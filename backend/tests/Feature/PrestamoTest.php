<?php

namespace Tests\Feature;

use App\Models\AuditoriaSancion;
use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Reglas de los préstamos del mostrador: alta, devolución y renovación.
 *
 * Desde la etapa 3 las operaciones van por la API (docs/api-contrato.md, sección 9); las
 * páginas web sólo traen el diseño.
 */
class PrestamoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operador = Usuario::factory()->operador()->create();
        $this->withToken($this->operador->createToken('web: prueba')->plainTextToken);
    }

    private function prestar(Socio $socio, Ejemplar $ejemplar, string $tipo = 'normal'): TestResponse
    {
        return $this->postJson('/api/v1/prestamos', [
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

        $this->prestar($socio, $ejemplar)->assertCreated();

        $prestamo = Prestamo::firstOrFail();
        $this->assertSame('2026-09-29 18:00', $prestamo->fecha_vencimiento->format('Y-m-d H:i'));
        $this->assertSame('activo', $prestamo->estado);
        $this->assertSame('prestado', $ejemplar->fresh()->estado);
    }

    public function test_prestamo_en_sala_marca_el_ejemplar_en_sala(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->prestar(Socio::factory()->create(), $ejemplar, 'sala')->assertCreated();

        $this->assertSame('en_sala', $ejemplar->fresh()->estado);
    }

    public function test_limite_de_tres_prestamos_simultaneos(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->count(3)->for($socio)->create();
        $cuarto = Ejemplar::factory()->create();

        $this->prestar($socio, $cuarto)
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio');

        $this->assertSame(3, $socio->prestamos()->count());
        $this->assertSame('disponible', $cuarto->fresh()->estado);
    }

    public function test_con_dos_prestamos_activos_puede_pedir_el_tercero(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->count(2)->for($socio)->create();
        Prestamo::factory()->count(2)->for($socio)->devuelto()->create();

        $this->prestar($socio, Ejemplar::factory()->create())->assertCreated();

        $this->assertSame(3, $socio->cantidadPrestamosActivos());
    }

    public function test_socio_sancionado_no_puede_pedir_prestamos(): void
    {
        $this->prestar(Socio::factory()->sancionado()->create(), Ejemplar::factory()->create())->assertStatus(409);

        $this->assertDatabaseCount('prestamos', 0);
    }

    public function test_socio_con_prestamos_vencidos_no_puede_pedir_prestamos(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->for($socio)->vencido()->create();

        $this->prestar($socio, Ejemplar::factory()->create())->assertStatus(409);

        $this->assertSame(1, $socio->prestamos()->count());
    }

    public function test_no_se_presta_un_ejemplar_no_disponible(): void
    {
        $prestado = Prestamo::factory()->create()->ejemplar;
        $reservado = Ejemplar::factory()->estado('reservado')->create();

        $this->prestar(Socio::factory()->create(), $prestado)->assertStatus(409);
        $this->prestar(Socio::factory()->create(), $reservado)->assertStatus(409);

        $this->assertDatabaseCount('prestamos', 1);
    }

    // ====================================
    // DEVOLUCIÓN
    // ====================================

    public function test_devolucion_en_termino_libera_el_ejemplar_sin_sancionar(): void
    {
        $prestamo = Prestamo::factory()->create();

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/devolucion", ['observacion' => 'Buen estado'])
            ->assertOk()
            ->assertJsonPath('meta.sancion_registrada', false);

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

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/devolucion", ['observacion' => null])
            ->assertOk()
            ->assertJsonPath('meta.sancion_registrada', true);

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

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/devolucion")->assertStatus(409);
    }

    // ====================================
    // RENOVACIÓN
    // ====================================

    public function test_renovacion_extiende_siete_dias_habiles_desde_hoy(): void
    {
        $this->travelTo(Carbon::parse('2026-09-14 10:00')); // lunes
        $prestamo = Prestamo::factory()->create();

        $this->travelTo(Carbon::parse('2026-09-21 09:00')); // lunes siguiente, antes del vencimiento

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/renovacion")->assertOk();

        $prestamo->refresh();
        $this->assertTrue($prestamo->renovado);
        $this->assertSame('2026-09-30 18:00', $prestamo->fecha_vencimiento->format('Y-m-d H:i'));
    }

    public function test_solo_se_permite_una_renovacion(): void
    {
        $prestamo = Prestamo::factory()->create();

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/renovacion")->assertOk();
        $vencimiento = $prestamo->fresh()->fecha_vencimiento;

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/renovacion")->assertStatus(409);

        $this->assertEquals($vencimiento, $prestamo->fresh()->fecha_vencimiento);
    }

    public function test_no_se_renueva_un_prestamo_vencido(): void
    {
        $prestamo = Prestamo::factory()->vencido()->create();

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/renovacion")->assertStatus(409);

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
    // BÚSQUEDA DE LOS FORMULARIOS
    // ====================================

    public function test_la_busqueda_de_los_formularios_usa_la_api(): void
    {
        $socio = Socio::factory()->create(['apellido' => 'Castro']);
        Prestamo::factory()->for($socio)->create();
        $ejemplar = Ejemplar::factory()->create(['codigo_ejemplar' => 'COD-001']);
        $ejemplar->libro->update(['titulo' => 'Estructuras de Datos']);

        $this->getJson('/api/v1/socios?buscar=Cas&por_pagina=10')
            ->assertOk()
            ->assertJsonPath('data.0.apellido', 'Castro')
            ->assertJsonPath('data.0.prestamos_activos', 1);

        $this->getJson('/api/v1/libros?buscar=Estructuras&disponibles=1&por_pagina=10')
            ->assertOk()
            ->assertJsonPath('data.0.titulo', 'Estructuras de Datos')
            ->assertJsonPath('data.0.ejemplares_disponibles', 1);

        $this->getJson("/api/v1/libros/{$ejemplar->id_libro}/ejemplares?estado=disponible")
            ->assertOk()
            ->assertJsonPath('data.0.codigo_ejemplar', 'COD-001');
    }

    // ====================================
    // PÁGINAS
    // ====================================

    public function test_las_paginas_no_traen_datos_y_piden_el_permiso(): void
    {
        $prestamo = Prestamo::factory()->vencido()->create();
        $codigo = $prestamo->ejemplar->codigo_ejemplar;

        foreach ([
            route('prestamos.index'),
            route('prestamos.create'),
            route('prestamos.show', $prestamo->id_prestamo),
            route('prestamos.devolucion', $prestamo->id_prestamo),
        ] as $pagina) {
            $this->actingAs($this->operador)->get($pagina)
                ->assertOk()
                ->assertSee('data-permiso="prestamos.gestionar"', false)
                ->assertDontSee($codigo);
        }

        $this->actingAs($this->operador)->get(route('prestamos.devolucion', $prestamo->id_prestamo))
            ->assertSee('data-id-prestamo="'.$prestamo->id_prestamo.'"', false);
    }

    public function test_las_operaciones_ya_no_van_al_servidor_web(): void
    {
        $prestamo = Prestamo::factory()->create();

        $this->actingAs($this->operador)->post('/prestamos', [])->assertMethodNotAllowed();
        $this->actingAs($this->operador)->post("/prestamos/{$prestamo->id_prestamo}/devolucion")->assertMethodNotAllowed();
        $this->actingAs($this->operador)->post("/prestamos/{$prestamo->id_prestamo}/renovacion")->assertNotFound();
        $this->actingAs($this->operador)->get('/buscar/socios?q=abc')->assertNotFound();

        $this->assertSame('activo', $prestamo->fresh()->estado);
    }
}
