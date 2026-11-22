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
    }

    public function test_el_socio_ve_solo_sus_prestamos_y_reservas(): void
    {
        $propio = Prestamo::factory()->for($this->socio)->create();
        $ajeno = Prestamo::factory()->create();
        $reservaPropia = Reserva::factory()->for($this->socio)->create();
        $reservaAjena = Reserva::factory()->create();

        $this->actingAs($this->usuario)->get(route('portal.prestamos'))
            ->assertOk()
            ->assertSee($propio->ejemplar->codigo_ejemplar)
            ->assertDontSee($ajeno->ejemplar->codigo_ejemplar);

        $this->actingAs($this->usuario)->get(route('portal.reservas.index'))
            ->assertOk()
            ->assertSee($reservaPropia->ejemplar->codigo_ejemplar)
            ->assertDontSee($reservaAjena->ejemplar->codigo_ejemplar);

        $this->actingAs($this->usuario)->get(route('portal.perfil'))->assertOk()->assertSee('Propio');
    }

    public function test_el_socio_reserva_y_la_fecha_fin_se_calcula_en_el_servidor(): void
    {
        $this->travelTo(Carbon::parse('2026-09-17 10:00')); // jueves
        $ejemplar = Ejemplar::factory()->create();

        $this->actingAs($this->usuario)->post(route('portal.reservas.store'), [
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => '2026-09-18',
            'fecha_fin' => '2027-01-01', // se ignora
        ])->assertRedirect(route('portal.reservas.index'));

        $reserva = $this->socio->reservas()->firstOrFail();
        $this->assertSame('2026-09-18', $reserva->fecha_inicio->toDateString());
        $this->assertSame('2026-09-29', $reserva->fecha_fin->toDateString());
        $this->assertSame('reservado', $ejemplar->fresh()->estado);
    }

    public function test_el_socio_no_puede_reservar_para_hoy(): void
    {
        $this->actingAs($this->usuario)->post(route('portal.reservas.store'), [
            'id_ejemplar' => Ejemplar::factory()->create()->id_ejemplar,
            'fecha_inicio' => today()->toDateString(),
        ])->assertSessionHasErrors('fecha_inicio');
    }

    public function test_socio_sancionado_no_puede_reservar(): void
    {
        $this->socio->forceFill(['sancionado' => true])->save();

        $this->actingAs($this->usuario)->post(route('portal.reservas.store'), [
            'id_ejemplar' => Ejemplar::factory()->create()->id_ejemplar,
            'fecha_inicio' => today()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('regla');

        $this->assertSame(0, $this->socio->reservas()->count());
    }

    public function test_cambio_de_la_propia_password_exige_la_actual(): void
    {
        $this->actingAs($this->usuario)->put(route('portal.perfil.password.update'), [
            'password_actual' => 'incorrecta',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])->assertSessionHasErrors('password_actual');

        $this->actingAs($this->usuario)->put(route('portal.perfil.password.update'), [
            'password_actual' => 'password',
            'password' => 'nueva-clave',
            'password_confirmation' => 'nueva-clave',
        ])->assertRedirect(route('portal.perfil'));

        $this->assertTrue(Hash::check('nueva-clave', $this->usuario->fresh()->password_hash));
    }

    public function test_pantalla_de_nueva_reserva_y_ejemplares_json(): void
    {
        $ejemplar = Ejemplar::factory()->create(['codigo_ejemplar' => 'PORTAL-1']);

        $this->actingAs($this->usuario)->get(route('portal.reservas.create'))->assertOk()->assertSee($ejemplar->libro->titulo);
        $this->actingAs($this->usuario)->getJson(route('portal.reservas.ejemplares', $ejemplar->libro))
            ->assertOk()
            ->assertJsonFragment(['codigo_ejemplar' => 'PORTAL-1']);
    }

    // --- Estado de la cuenta: lo mismo que muestra la aplicación ---------------------

    public function test_sin_sanciones_el_perfil_dice_que_puede_operar(): void
    {
        $this->actingAs($this->usuario)->get(route('portal.perfil'))
            ->assertOk()
            ->assertSee('Sin sanciones')
            ->assertSee('Es posible pedir prestados y reservar libros con normalidad.');
    }

    public function test_con_una_sancion_muestra_cuantas_lleva_y_no_el_mensaje_anterior(): void
    {
        $this->socio->forceFill(['sancionado' => true, 'sanciones_acumuladas' => 1])->save();

        $this->actingAs($this->usuario)->get(route('portal.perfil'))
            ->assertSee('1 de 3 sanciones')
            ->assertSee('No es posible pedir, reservar ni renovar libros.')
            // El aviso de la Etapa 1, de cuando la sanción era indefinida.
            ->assertDontSee('Usted se encuentra sancionado')
            ->assertDontSee('Sin sanciones');
    }

    public function test_suspendido_muestra_hasta_cuando_y_no_ofrece_reservar(): void
    {
        $hasta = now()->addDays(10);
        $this->socio->forceFill([
            'sancionado' => true,
            'sanciones_acumuladas' => 3,
            'suspendido_hasta' => $hasta,
        ])->save();

        $this->actingAs($this->usuario)->get(route('portal.reservas.index'))
            ->assertSee('Cuenta suspendida')
            ->assertSee($hasta->format('d/m/Y'))
            ->assertDontSee(route('portal.reservas.create'));
    }

    public function test_cumplida_la_suspension_ya_no_figura_sancionado(): void
    {
        $this->socio->forceFill([
            'sancionado' => true,
            'sanciones_acumuladas' => 3,
            'suspendido_hasta' => now()->subDay(),
        ])->save();

        $this->actingAs($this->usuario)->get(route('portal.perfil'))
            ->assertSee('Sin sanciones')
            ->assertDontSee('Cuenta suspendida');
    }

    public function test_un_prestamo_vencido_se_avisa_en_el_panel_y_el_perfil(): void
    {
        Prestamo::factory()->vencido()->for($this->socio)->create();

        $this->actingAs($this->usuario)->get(route('portal.perfil'))
            ->assertSee('1 préstamo vencido')
            ->assertSee('al devolverlo se registra una sanción')
            ->assertDontSee('Sin sanciones');

        // El panel lo muestra con el resumen de GET /cuenta (resources/js/paginas/inicio.js).
        $this->withToken($this->usuario->createToken('web: Firefox')->plainTextToken)
            ->getJson('/api/v1/cuenta')
            ->assertJsonPath('data.socio.estado_cuenta.resumen.nivel', 'danger')
            ->assertJsonPath('data.socio.estado_cuenta.resumen.icono', 'clock-history')
            ->assertJsonPath('data.socio.estado_cuenta.resumen.titulo', '1 préstamo vencido');
    }

    public function test_el_inicio_no_trae_datos_de_la_cuenta(): void
    {
        Prestamo::factory()->vencido()->for($this->socio)->create();

        $this->actingAs($this->usuario)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="panel-socio"', false)
            ->assertDontSee('préstamo vencido');
    }

    // --- Cancelación de la propia reserva (RF-09) ------------------------------------

    public function test_el_socio_cancela_su_reserva_y_el_ejemplar_queda_libre(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();

        $this->actingAs($this->usuario)->get(route('portal.reservas.index'))
            ->assertSee(route('portal.reservas.cancelar', $reserva));

        $this->actingAs($this->usuario)
            ->post(route('portal.reservas.cancelar', $reserva))
            ->assertRedirect(route('portal.reservas.index'))
            ->assertSessionHas('success');

        $reserva->refresh();
        $this->assertSame(Reserva::ESTADO_CANCELADA, $reserva->estado);
        // Sin motivo, queda registrado de dónde vino la cancelación.
        $this->assertSame('Cancelada por el socio desde el portal web.', $reserva->motivo_cancelacion);
        $this->assertSame(Ejemplar::ESTADO_DISPONIBLE, $reserva->ejemplar->fresh()->estado);
    }

    public function test_el_motivo_de_la_cancelacion_es_opcional_pero_se_guarda(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();

        $this->actingAs($this->usuario)
            ->post(route('portal.reservas.cancelar', $reserva), ['motivo' => 'Lo conseguí prestado.']);

        $this->assertSame('Lo conseguí prestado.', $reserva->fresh()->motivo_cancelacion);
    }

    public function test_no_puede_cancelar_la_reserva_de_otro_socio(): void
    {
        $ajena = Reserva::factory()->create();

        $this->actingAs($this->usuario)
            ->post(route('portal.reservas.cancelar', $ajena))
            ->assertNotFound();

        $this->assertSame(Reserva::ESTADO_PENDIENTE, $ajena->fresh()->estado);
    }

    public function test_no_puede_cancelar_una_reserva_ya_retirada(): void
    {
        $reserva = Reserva::factory()->for($this->socio)->create();
        $reserva->forceFill(['estado' => Reserva::ESTADO_EJECUTADA])->save();

        $this->actingAs($this->usuario)
            ->post(route('portal.reservas.cancelar', $reserva))
            ->assertSessionHasErrors('regla');

        $this->assertSame(Reserva::ESTADO_EJECUTADA, $reserva->fresh()->estado);
    }
}
