<?php

namespace Tests\Feature;

use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operador = Usuario::factory()->operador()->create();
    }

    private function reservar(Socio $socio, Ejemplar $ejemplar, int $desde = 1, int $hasta = 4)
    {
        return $this->actingAs($this->operador)
            ->from(route('reservas.create'))
            ->post(route('reservas.store'), [
                'id_socio' => $socio->id_socio,
                'id_ejemplar' => $ejemplar->id_ejemplar,
                'fecha_inicio' => today()->addDays($desde)->toDateString(),
                'fecha_fin' => today()->addDays($hasta)->toDateString(),
            ]);
    }

    public function test_crea_reserva_y_marca_el_ejemplar_reservado(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->reservar(Socio::factory()->create(), $ejemplar)
            ->assertRedirect(route('reservas.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('pendiente', Reserva::firstOrFail()->estado);
        $this->assertSame('reservado', $ejemplar->fresh()->estado);
    }

    public function test_fechas_invalidas_son_rechazadas(): void
    {
        $this->reservar(Socio::factory()->create(), Ejemplar::factory()->create(), -1, 2)
            ->assertSessionHasErrors('fecha_inicio');

        $this->reservar(Socio::factory()->create(), Ejemplar::factory()->create(), 3, 3)
            ->assertSessionHasErrors('fecha_fin');
    }

    public function test_solo_un_ejemplar_por_libro(): void
    {
        $socio = Socio::factory()->create();
        $primero = Ejemplar::factory()->create();
        $segundo = Ejemplar::factory()->for($primero->libro)->create();

        $this->reservar($socio, $primero)->assertSessionHasNoErrors();
        $this->reservar($socio, $segundo)->assertSessionHasErrors('regla');

        $this->assertSame(1, $socio->reservas()->count());
    }

    public function test_no_se_reserva_un_ejemplar_ya_reservado_o_prestado(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $this->reservar(Socio::factory()->create(), $ejemplar)->assertSessionHasNoErrors();

        $this->reservar(Socio::factory()->create(), $ejemplar)->assertSessionHasErrors('regla');
        $this->reservar(Socio::factory()->create(), Prestamo::factory()->create()->ejemplar)->assertSessionHasErrors('regla');
    }

    public function test_reserva_respeta_el_limite_de_tres_libros(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->count(2)->for($socio)->create();

        $this->reservar($socio, Ejemplar::factory()->create(), 1, 4)->assertSessionHasNoErrors();
        // 2 préstamos + 1 reserva vigente al retiro + esta = 4 > 3
        $this->reservar($socio, Ejemplar::factory()->create(), 2, 5)->assertSessionHasErrors('regla');
    }

    public function test_socio_sancionado_no_puede_reservar(): void
    {
        $this->reservar(Socio::factory()->sancionado()->create(), Ejemplar::factory()->create())
            ->assertSessionHasErrors('regla');

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_al_retirar_la_reserva_se_convierte_en_prestamo(): void
    {
        $reserva = Reserva::factory()->create();

        $this->actingAs($this->operador)->post(route('reservas.ejecutar', $reserva))->assertSessionHasNoErrors();

        $reserva->refresh();
        $prestamo = Prestamo::where('id_reserva', $reserva->id_reserva)->firstOrFail();

        $this->assertSame('ejecutada', $reserva->estado);
        $this->assertNotNull($reserva->fecha_retiro);
        $this->assertSame($reserva->id_socio, $prestamo->id_socio);
        $this->assertSame($reserva->fecha_fin->toDateString().' 18:00', $prestamo->fecha_vencimiento->format('Y-m-d H:i'));
        $this->assertSame('prestado', $reserva->ejemplar->estado);
    }

    public function test_retiro_con_prestamos_vencidos_cancela_la_reserva(): void
    {
        $reserva = Reserva::factory()->create();
        Prestamo::factory()->vencido()->create(['id_socio' => $reserva->id_socio]);

        $this->actingAs($this->operador)
            ->post(route('reservas.ejecutar', $reserva))
            ->assertSessionHasErrors('regla');

        $reserva->refresh();
        $this->assertSame('cancelada', $reserva->estado);
        $this->assertSame('disponible', $reserva->ejemplar->estado);
        $this->assertDatabaseMissing('prestamos', ['id_reserva' => $reserva->id_reserva]);
    }

    public function test_cancelar_libera_el_ejemplar(): void
    {
        $reserva = Reserva::factory()->create();

        $this->actingAs($this->operador)
            ->post(route('reservas.cancelar', $reserva), ['motivo' => 'El socio no puede venir'])
            ->assertSessionHas('success');

        $reserva->refresh();
        $this->assertSame('cancelada', $reserva->estado);
        $this->assertSame('El socio no puede venir', $reserva->motivo_cancelacion);
        $this->assertSame('disponible', $reserva->ejemplar->estado);
    }

    public function test_cancelar_requiere_motivo_y_reserva_pendiente(): void
    {
        $reserva = Reserva::factory()->create();

        $this->actingAs($this->operador)->post(route('reservas.cancelar', $reserva), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->actingAs($this->operador)->post(route('reservas.ejecutar', $reserva));

        $this->actingAs($this->operador)->post(route('reservas.cancelar', $reserva), ['motivo' => 'Tarde'])
            ->assertSessionHasErrors('regla');
        $this->assertSame('prestado', $reserva->ejemplar->fresh()->estado);
    }

    public function test_listado_y_detalle(): void
    {
        $reserva = Reserva::factory()->create();

        $this->actingAs($this->operador)->get(route('reservas.index'))->assertOk()->assertSee($reserva->ejemplar->codigo_ejemplar);
        $this->actingAs($this->operador)->get(route('reservas.show', $reserva))->assertOk();
        $this->actingAs($this->operador)->get(route('reservas.create'))->assertOk();
    }
}
