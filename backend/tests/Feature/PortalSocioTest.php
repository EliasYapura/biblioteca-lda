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
}
