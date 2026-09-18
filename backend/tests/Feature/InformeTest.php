<?php

namespace Tests\Feature;

use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InformeTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operador = Usuario::factory()->operador()->create();
    }

    public function test_indice_muestra_contadores(): void
    {
        Prestamo::factory()->vencido()->create();
        Prestamo::factory()->create();

        $this->actingAs($this->operador)->get(route('informes.index'))
            ->assertOk()
            ->assertSee('Libros No Devueltos')
            ->assertSee('Historial Completo');
    }

    public function test_libros_no_devueltos_lista_solo_vencidos(): void
    {
        $vencido = Prestamo::factory()->vencido()->create();
        $enTermino = Prestamo::factory()->create();

        $this->actingAs($this->operador)->get(route('informes.vencidos'))
            ->assertOk()
            ->assertSee($vencido->ejemplar->codigo_ejemplar)
            ->assertDontSee($enTermino->ejemplar->codigo_ejemplar);
    }

    public function test_por_vencer_filtra_por_fecha(): void
    {
        $prestamo = Prestamo::factory()->create();
        $fecha = $prestamo->fecha_vencimiento->toDateString();

        $this->actingAs($this->operador)->get(route('informes.por-vencer', ['fecha' => $fecha]))
            ->assertOk()->assertSee($prestamo->ejemplar->codigo_ejemplar);

        $this->actingAs($this->operador)->get(route('informes.por-vencer'))
            ->assertOk()->assertDontSee($prestamo->ejemplar->codigo_ejemplar);

        $this->actingAs($this->operador)->get(route('informes.por-vencer', ['fecha' => 'no-es-fecha']))->assertOk();
    }

    public function test_reservas_del_dia(): void
    {
        $hoy = Reserva::factory()->create(['fecha_inicio' => today(), 'fecha_fin' => today()->addDays(2)]);
        $manana = Reserva::factory()->create();

        $this->actingAs($this->operador)->get(route('informes.reservas-dia'))
            ->assertOk()
            ->assertSee($hoy->ejemplar->codigo_ejemplar)
            ->assertDontSee($manana->ejemplar->codigo_ejemplar);
    }

    public function test_historial_aplica_filtros(): void
    {
        $socio = Socio::factory()->create(['apellido' => 'Zabaleta']);
        $delSocio = Prestamo::factory()->for($socio)->devuelto()->create();
        $otro = Prestamo::factory()->create();

        $this->actingAs($this->operador)->get(route('informes.historial', ['socio' => 'Zabaleta']))
            ->assertOk()
            ->assertSee($delSocio->ejemplar->codigo_ejemplar)
            ->assertDontSee($otro->ejemplar->codigo_ejemplar);

        $this->actingAs($this->operador)->get(route('informes.historial', ['estado' => 'activo']))
            ->assertOk()
            ->assertSee($otro->ejemplar->codigo_ejemplar)
            ->assertDontSee($delSocio->ejemplar->codigo_ejemplar);

        $this->actingAs($this->operador)
            ->get(route('informes.historial', ['fecha_desde' => '2026-05-10', 'fecha_hasta' => '2026-05-01']))
            ->assertSessionHasErrors('fecha_hasta');
    }
}
