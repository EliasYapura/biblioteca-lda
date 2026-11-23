<?php

namespace Tests\Feature;

use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Portal web del socio. Desde la etapa 3 sus páginas sólo traen el diseño y usan la API con
 * el token del socio, el mismo que usa la aplicación pero con el cliente "web": estos tests
 * prueban esos pedidos y que las páginas no traen datos.
 */
class PortalSocioTest extends TestCase
{
    use RefreshDatabase;

    private Socio $socio;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->socio = Socio::factory()->create(['apellido' => 'Propio']);
        $this->usuario = Usuario::factory()->socio($this->socio)->create();
        $this->withToken($this->usuario->createToken('web: Firefox en Windows')->plainTextToken);
    }

    public function test_el_socio_ve_solo_sus_prestamos_y_reservas(): void
    {
        $propio = Prestamo::factory()->for($this->socio)->create();
        Prestamo::factory()->create();
        $reservaPropia = Reserva::factory()->for($this->socio)->create();
        Reserva::factory()->create();

        $this->getJson('/api/v1/prestamos?estado=activos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_prestamo', $propio->id_prestamo);

        $this->getJson('/api/v1/reservas?estado=pendientes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_reserva', $reservaPropia->id_reserva);

        $this->getJson('/api/v1/cuenta')->assertOk()->assertJsonPath('data.socio.apellido', 'Propio');
    }

    public function test_el_socio_reserva_y_la_fecha_fin_se_calcula_en_el_servidor(): void
    {
        $this->travelTo(Carbon::parse('2026-09-17 10:00')); // jueves
        $ejemplar = Ejemplar::factory()->create();

        $this->postJson('/api/v1/reservas', [
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => '2026-09-18',
        ])->assertCreated();

        $reserva = $this->socio->reservas()->firstOrFail();
        $this->assertSame('2026-09-18', $reserva->fecha_inicio->toDateString());
        $this->assertSame('2026-09-29', $reserva->fecha_fin->toDateString());
        $this->assertSame('reservado', $ejemplar->fresh()->estado);
    }

    public function test_el_socio_no_elige_la_fecha_de_fin_ni_reserva_para_hoy(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $this->postJson('/api/v1/reservas', [
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => today()->toDateString(),
            'fecha_fin' => '2027-01-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fecha_inicio', 'fecha_fin'], 'errores');
    }

    public function test_socio_sancionado_no_puede_reservar(): void
    {
        $this->socio->forceFill(['sancionado' => true])->save();

        $this->postJson('/api/v1/reservas', [
            'id_ejemplar' => Ejemplar::factory()->create()->id_ejemplar,
            'fecha_inicio' => today()->addDays(2)->toDateString(),
        ])->assertStatus(409);

        $this->assertSame(0, $this->socio->reservas()->count());
    }

    public function test_cambio_de_la_propia_password_exige_la_actual_y_conserva_esta_sesion(): void
    {
        $this->usuario->createToken('app: Pixel');

        $this->putJson('/api/v1/cuenta/password', [
            'password_actual' => 'incorrecta',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password_actual'], 'errores');

        $this->putJson('/api/v1/cuenta/password', [
            'password_actual' => 'password',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('nueva-clave', $this->usuario->fresh()->password_hash));
        $this->assertSame(['web: Firefox en Windows'], $this->usuario->tokens()->pluck('name')->all());
    }

    public function test_la_nueva_reserva_ofrece_los_libros_con_ejemplares_disponibles(): void
    {
        $ejemplar = Ejemplar::factory()->create(['codigo_ejemplar' => 'PORTAL-1']);
        Ejemplar::factory()->prestado()->create();

        $this->getJson('/api/v1/catalogo/libros?disponibles=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_libro', $ejemplar->id_libro);

        $this->getJson("/api/v1/catalogo/libros/{$ejemplar->id_libro}/circulacion")
            ->assertOk()
            ->assertJsonPath('data.ejemplares.0.codigo_ejemplar', 'PORTAL-1');
    }

    // --- Estado de la cuenta: lo mismo que muestra la aplicación ---------------------

    public function test_sin_sanciones_dice_que_puede_operar(): void
    {
        $this->getJson('/api/v1/cuenta')
            ->assertJsonPath('data.socio.estado_cuenta.resumen.titulo', 'Sin sanciones')
            ->assertJsonPath('data.socio.estado_cuenta.resumen.detalle', 'Es posible pedir prestados y reservar libros con normalidad.')
            ->assertJsonPath('data.socio.estado_cuenta.resumen.puede_operar', true);
    }

    public function test_con_una_sancion_muestra_cuantas_lleva(): void
    {
        $this->socio->forceFill(['sancionado' => true, 'sanciones_acumuladas' => 1])->save();

        $resumen = $this->getJson('/api/v1/cuenta')->json('data.socio.estado_cuenta.resumen');

        $this->assertSame('1 de 3 sanciones', $resumen['titulo']);
        $this->assertStringContainsString('No es posible pedir, reservar ni renovar libros.', $resumen['detalle']);
        $this->assertFalse($resumen['puede_operar']);
    }

    public function test_suspendido_muestra_hasta_cuando_y_no_puede_reservar(): void
    {
        $hasta = now()->addDays(10);
        $this->socio->forceFill(['sancionado' => true, 'sanciones_acumuladas' => 3, 'suspendido_hasta' => $hasta])->save();

        $resumen = $this->getJson('/api/v1/cuenta')->json('data.socio.estado_cuenta.resumen');

        $this->assertSame('Cuenta suspendida', $resumen['titulo']);
        $this->assertStringContainsString($hasta->format('d/m/Y'), $resumen['detalle']);
        // La página de reservas sólo ofrece "Nueva Reserva" si puede operar.
        $this->assertFalse($resumen['puede_operar']);
    }

    public function test_cumplida_la_suspension_ya_no_figura_sancionado(): void
    {
        $this->socio->forceFill(['sancionado' => true, 'sanciones_acumuladas' => 3, 'suspendido_hasta' => now()->subDay()])->save();

        $this->getJson('/api/v1/cuenta')
            ->assertJsonPath('data.socio.estado_cuenta.resumen.titulo', 'Sin sanciones');
    }

    public function test_un_prestamo_vencido_se_avisa(): void
    {
        Prestamo::factory()->vencido()->for($this->socio)->create();

        $resumen = $this->getJson('/api/v1/cuenta')->json('data.socio.estado_cuenta.resumen');

        $this->assertSame('danger', $resumen['nivel']);
        $this->assertSame('clock-history', $resumen['icono']);
        $this->assertSame('1 préstamo vencido', $resumen['titulo']);
        $this->assertStringContainsString('al devolverlo se registra una sanción', $resumen['detalle']);
    }

    // --- Cancelación de la propia reserva (RF-09) ------------------------------------

    public function test_el_socio_cancela_su_reserva_y_queda_registrado_que_fue_desde_la_web(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion")->assertOk();

        $reserva->refresh();
        $this->assertSame(Reserva::ESTADO_CANCELADA, $reserva->estado);
        // Sin motivo, queda registrado de dónde vino la cancelación.
        $this->assertSame('Cancelada por el socio desde el portal web.', $reserva->motivo_cancelacion);
        $this->assertSame(Ejemplar::ESTADO_DISPONIBLE, $reserva->ejemplar->fresh()->estado);
    }

    public function test_desde_la_aplicacion_la_cancelacion_sin_motivo_lo_dice(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();
        $this->app['auth']->forgetGuards();

        $this->withToken($this->usuario->createToken('app: Pixel')->plainTextToken)
            ->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion")
            ->assertOk();

        $this->assertSame('Cancelada por el socio desde la aplicación.', $reserva->fresh()->motivo_cancelacion);
    }

    public function test_el_motivo_de_la_cancelacion_es_opcional_pero_se_guarda(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion", ['motivo' => 'Lo conseguí prestado.'])->assertOk();

        $this->assertSame('Lo conseguí prestado.', $reserva->fresh()->motivo_cancelacion);
    }

    public function test_no_puede_cancelar_la_reserva_de_otro_socio(): void
    {
        $ajena = Reserva::factory()->create();

        $this->postJson("/api/v1/reservas/{$ajena->id_reserva}/cancelacion")->assertNotFound();

        $this->assertSame(Reserva::ESTADO_PENDIENTE, $ajena->fresh()->estado);
    }

    public function test_no_puede_cancelar_una_reserva_ya_retirada(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();
        $reserva->forceFill(['estado' => Reserva::ESTADO_EJECUTADA])->save();

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion")->assertStatus(409);

        $this->assertSame(Reserva::ESTADO_EJECUTADA, $reserva->fresh()->estado);
    }

    // --- Páginas -----------------------------------------------------------------

    public function test_las_paginas_no_traen_datos_y_piden_el_permiso(): void
    {
        $prestamo = Prestamo::factory()->vencido()->for($this->socio)->create();

        foreach (['portal.perfil', 'portal.perfil.password.edit', 'portal.prestamos', 'portal.reservas.index', 'portal.reservas.create'] as $ruta) {
            $this->actingAs($this->usuario)->get(route($ruta))
                ->assertOk()
                ->assertSee('data-permiso="cuenta.propia"', false)
                ->assertDontSee('Propio')
                ->assertDontSee($prestamo->ejemplar->codigo_ejemplar);
        }

        $this->actingAs($this->usuario)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="panel-socio"', false)
            ->assertDontSee('préstamo vencido');
    }

    public function test_las_operaciones_ya_no_van_al_servidor_web(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();

        $this->actingAs($this->usuario)->post("/mi-cuenta/reservas/{$reserva->id_reserva}/cancelacion")->assertNotFound();
        $this->actingAs($this->usuario)->post('/mi-cuenta/reservas', [])->assertMethodNotAllowed();
        $this->actingAs($this->usuario)->put('/mi-cuenta/password', [])->assertMethodNotAllowed();
        $this->actingAs($this->usuario)->get('/mi-cuenta/perfil/dni/frente')->assertNotFound();

        $this->assertSame(Reserva::ESTADO_PENDIENTE, $reserva->fresh()->estado);
    }
}
