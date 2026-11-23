<?php

namespace Tests\Feature;

use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Informes del personal. Desde la etapa 3 cada informe es un filtro de GET /api/v1/prestamos
 * o /reservas (docs/api-contrato.md, sección 13): estos tests prueban los filtros que usa
 * cada página, y que las páginas no traen datos.
 */
class InformeTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operador = Usuario::factory()->operador()->create();
        $this->withToken($this->operador->createToken('web: prueba')->plainTextToken);
    }

    public function test_los_indicadores_salen_de_los_totales_de_cada_filtro(): void
    {
        $this->travelTo(today()->setTime(10, 0));
        Prestamo::factory()->vencido()->create();
        Prestamo::factory()->create(['fecha_vencimiento' => today()->setTime(18, 0)]);
        Prestamo::factory()->devuelto()->create();
        Reserva::factory()->create(['fecha_inicio' => today(), 'fecha_fin' => today()->addDays(2)]);

        $total = fn (string $ruta) => $this->getJson("/api/v1/{$ruta}&por_pagina=1")->assertOk()->json('meta.total');

        $this->assertSame(1, $total('prestamos?estado=vencidos'));
        $this->assertSame(1, $total('prestamos?estado=activos&vence='.today()->toDateString()));
        $this->assertSame(1, $total('reservas?estado=pendientes&retiro='.today()->toDateString()));
        $this->assertSame(2, $total('prestamos?estado=activos'));
        $this->assertSame(3, $total('prestamos?estado=todos'));
    }

    public function test_libros_no_devueltos_trae_solo_vencidos_con_el_contacto_del_socio(): void
    {
        $vencido = Prestamo::factory()->vencido()->create();
        Prestamo::factory()->create();

        $this->getJson('/api/v1/prestamos?estado=vencidos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_prestamo', $vencido->id_prestamo)
            ->assertJsonPath('data.0.socio.telefono', $vencido->socio->telefono)
            ->assertJsonPath('data.0.socio.correo', $vencido->socio->correo);
    }

    public function test_por_vencer_filtra_por_fecha(): void
    {
        $prestamo = Prestamo::factory()->create();
        $fecha = $prestamo->fecha_vencimiento->toDateString();

        $this->getJson("/api/v1/prestamos?estado=activos&vence={$fecha}")
            ->assertOk()
            ->assertJsonPath('data.0.id_prestamo', $prestamo->id_prestamo);

        $this->getJson('/api/v1/prestamos?estado=activos&vence='.today()->subDay()->toDateString())
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/prestamos?estado=activos&vence=no-es-fecha')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vence'], 'errores');
    }

    public function test_reservas_del_dia(): void
    {
        $hoy = Reserva::factory()->create(['fecha_inicio' => today(), 'fecha_fin' => today()->addDays(2)]);
        Reserva::factory()->create();

        $this->getJson('/api/v1/reservas?estado=pendientes&retiro='.today()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_reserva', $hoy->id_reserva)
            ->assertJsonPath('data.0.socio.telefono', $hoy->socio->telefono);
    }

    public function test_historial_aplica_filtros(): void
    {
        $socio = Socio::factory()->create(['apellido' => 'Zabaleta']);
        $delSocio = Prestamo::factory()->for($socio)->devuelto()->create();
        $otro = Prestamo::factory()->create();

        $this->getJson('/api/v1/prestamos?estado=todos&socio=Zabaleta')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_prestamo', $delSocio->id_prestamo);

        $this->getJson('/api/v1/prestamos?estado=activos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_prestamo', $otro->id_prestamo);

        $this->getJson('/api/v1/prestamos?estado=todos&retiro_desde=2026-05-10&retiro_hasta=2026-05-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['retiro_hasta'], 'errores');
    }

    public function test_las_paginas_no_traen_datos_y_piden_el_permiso(): void
    {
        $vencido = Prestamo::factory()->vencido()->create();
        $codigo = $vencido->ejemplar->codigo_ejemplar;

        foreach (['informes.index', 'informes.vencidos', 'informes.por-vencer', 'informes.reservas-dia', 'informes.historial'] as $ruta) {
            $this->actingAs($this->operador)->get(route($ruta))
                ->assertOk()
                ->assertSee('data-permiso="prestamos.gestionar"', false)
                ->assertDontSee($codigo);
        }
    }
}
