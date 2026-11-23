<?php

namespace Tests\Feature;

use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Reglas de las reservas del mostrador: alta, retiro y cancelación.
 *
 * Desde la etapa 3 las operaciones van por la API (docs/api-contrato.md, sección 10); las
 * páginas web sólo traen el diseño.
 */
class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $operador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operador = Usuario::factory()->operador()->create();
        $this->withToken($this->operador->createToken('web: prueba')->plainTextToken);
    }

    private function reservar(Socio $socio, Ejemplar $ejemplar, int $desde = 1, int $hasta = 4): TestResponse
    {
        return $this->postJson('/api/v1/reservas', [
            'id_socio' => $socio->id_socio,
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => today()->addDays($desde)->toDateString(),
            'fecha_fin' => today()->addDays($hasta)->toDateString(),
        ]);
    }

    public function test_crea_reserva_y_marca_el_ejemplar_reservado(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->reservar(Socio::factory()->create(), $ejemplar)->assertCreated();

        $this->assertSame('pendiente', Reserva::firstOrFail()->estado);
        $this->assertSame('reservado', $ejemplar->fresh()->estado);
    }

    public function test_fechas_invalidas_son_rechazadas(): void
    {
        $this->reservar(Socio::factory()->create(), Ejemplar::factory()->create(), -1, 2)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_inicio'], 'errores');

        $this->reservar(Socio::factory()->create(), Ejemplar::factory()->create(), 3, 3)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_fin'], 'errores');
    }

    public function test_solo_un_ejemplar_por_libro(): void
    {
        $socio = Socio::factory()->create();
        $primero = Ejemplar::factory()->create();
        $segundo = Ejemplar::factory()->for($primero->libro)->create();

        $this->reservar($socio, $primero)->assertCreated();
        $this->reservar($socio, $segundo)->assertStatus(409)->assertJsonPath('codigo', 'regla_negocio');

        $this->assertSame(1, $socio->reservas()->count());
    }

    public function test_no_se_reserva_un_ejemplar_ya_reservado_o_prestado(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $this->reservar(Socio::factory()->create(), $ejemplar)->assertCreated();

        $this->reservar(Socio::factory()->create(), $ejemplar)->assertStatus(409);
        $this->reservar(Socio::factory()->create(), Prestamo::factory()->create()->ejemplar)->assertStatus(409);
    }

    public function test_reserva_respeta_el_limite_de_tres_libros(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->count(2)->for($socio)->create();

        $this->reservar($socio, Ejemplar::factory()->create(), 1, 4)->assertCreated();
        // 2 préstamos + 1 reserva vigente al retiro + esta = 4 > 3
        $this->reservar($socio, Ejemplar::factory()->create(), 2, 5)->assertStatus(409);
    }

    public function test_socio_sancionado_no_puede_reservar(): void
    {
        $this->reservar(Socio::factory()->sancionado()->create(), Ejemplar::factory()->create())->assertStatus(409);

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_al_retirar_la_reserva_se_convierte_en_prestamo(): void
    {
        $reserva = Reserva::factory()->create();

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/ejecucion")->assertCreated();

        $reserva->refresh();
        $prestamo = Prestamo::where('id_reserva', $reserva->id_reserva)->firstOrFail();

        $this->assertSame('ejecutada', $reserva->estado);
        $this->assertNotNull($reserva->fecha_retiro);
        $this->assertSame($reserva->id_socio, $prestamo->id_socio);
        $this->assertSame($reserva->fecha_fin->toDateString().' 18:00', $prestamo->fecha_vencimiento->format('Y-m-d H:i'));
        $this->assertSame('prestado', $reserva->ejemplar->estado);

        // El detalle de la reserva indica el préstamo en que se convirtió.
        $this->getJson("/api/v1/reservas/{$reserva->id_reserva}")
            ->assertJsonPath('data.id_prestamo', $prestamo->id_prestamo);
    }

    public function test_retiro_con_prestamos_vencidos_cancela_la_reserva(): void
    {
        $reserva = Reserva::factory()->create();
        Prestamo::factory()->vencido()->create(['id_socio' => $reserva->id_socio]);

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/ejecucion")->assertStatus(409);

        $reserva->refresh();
        $this->assertSame('cancelada', $reserva->estado);
        $this->assertSame('disponible', $reserva->ejemplar->estado);
        $this->assertDatabaseMissing('prestamos', ['id_reserva' => $reserva->id_reserva]);
    }

    public function test_cancelar_libera_el_ejemplar(): void
    {
        $reserva = Reserva::factory()->create();

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion", ['motivo' => 'El socio no puede venir'])
            ->assertOk();

        $reserva->refresh();
        $this->assertSame('cancelada', $reserva->estado);
        $this->assertSame('El socio no puede venir', $reserva->motivo_cancelacion);
        $this->assertSame('disponible', $reserva->ejemplar->estado);
    }

    public function test_cancelar_requiere_motivo_y_reserva_pendiente(): void
    {
        $reserva = Reserva::factory()->create();

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion", ['motivo' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo'], 'errores');

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/ejecucion")->assertCreated();

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion", ['motivo' => 'Tarde'])->assertStatus(409);
        $this->assertSame('prestado', $reserva->ejemplar->fresh()->estado);
    }

    public function test_las_paginas_no_traen_datos_y_piden_el_permiso(): void
    {
        $reserva = Reserva::factory()->create();
        $codigo = $reserva->ejemplar->codigo_ejemplar;

        foreach ([route('reservas.index'), route('reservas.create'), route('reservas.show', $reserva->id_reserva)] as $pagina) {
            $this->actingAs($this->operador)->get($pagina)
                ->assertOk()
                ->assertSee('data-permiso="reservas.gestionar"', false)
                ->assertDontSee($codigo);
        }
    }

    public function test_las_operaciones_ya_no_van_al_servidor_web(): void
    {
        $reserva = Reserva::factory()->create();

        $this->actingAs($this->operador)->post('/reservas', [])->assertMethodNotAllowed();
        $this->actingAs($this->operador)->post("/reservas/{$reserva->id_reserva}/ejecucion")->assertNotFound();
        $this->actingAs($this->operador)->post("/reservas/{$reserva->id_reserva}/cancelacion", ['motivo' => 'X'])->assertNotFound();

        $this->assertSame('pendiente', $reserva->fresh()->estado);
    }
}
