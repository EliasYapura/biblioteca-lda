<?php

namespace Tests\Feature;

use App\Models\AuditoriaSancion;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SancionTest extends TestCase
{
    use RefreshDatabase;

    public function test_levantar_sancion_registra_auditoria(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = Socio::factory()->sancionado()->create();

        $this->actingAs($operador)
            ->delete(route('socios.sancion.destroy', $socio), ['motivo' => 'Presentó certificado médico'])
            ->assertRedirect(route('socios.show', $socio))
            ->assertSessionHas('success');

        $this->assertFalse($socio->fresh()->sancionado);
        $this->assertDatabaseHas('auditoria_sanciones', [
            'id_socio' => $socio->id_socio,
            'id_usuario' => $operador->id_usuario,
            'accion' => AuditoriaSancion::ACCION_LEVANTADA,
            'motivo' => 'Presentó certificado médico',
        ]);
    }

    public function test_administrador_tambien_puede_levantar_sancion(): void
    {
        $socio = Socio::factory()->sancionado()->create();

        $this->actingAs(Usuario::factory()->administrador()->create())
            ->delete(route('socios.sancion.destroy', $socio), ['motivo' => 'Revisión del caso']);

        $this->assertFalse($socio->fresh()->sancionado);
    }

    public function test_el_motivo_es_obligatorio(): void
    {
        $socio = Socio::factory()->sancionado()->create();

        $this->actingAs(Usuario::factory()->operador()->create())
            ->delete(route('socios.sancion.destroy', $socio), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->assertTrue($socio->fresh()->sancionado);
        $this->assertDatabaseCount('auditoria_sanciones', 0);
    }

    public function test_no_se_levanta_sancion_de_socio_no_sancionado(): void
    {
        $socio = Socio::factory()->create();

        $this->actingAs(Usuario::factory()->operador()->create())
            ->delete(route('socios.sancion.destroy', $socio), ['motivo' => 'Sin sanción previa'])
            ->assertSessionHasErrors('regla');

        $this->assertDatabaseCount('auditoria_sanciones', 0);
    }

    public function test_un_socio_no_puede_levantar_sanciones(): void
    {
        $socio = Socio::factory()->sancionado()->create();
        $usuarioSocio = Usuario::factory()->socio($socio)->create();

        $this->actingAs($usuarioSocio)
            ->delete(route('socios.sancion.destroy', $socio), ['motivo' => 'Me la saco yo'])
            ->assertRedirect(route('dashboard'));

        $this->assertTrue($socio->fresh()->sancionado);
    }

    public function test_boton_levantar_sancion_visible_solo_si_esta_sancionado(): void
    {
        $operador = Usuario::factory()->operador()->create();

        $this->actingAs($operador)
            ->get(route('socios.show', Socio::factory()->sancionado()->create()))
            ->assertOk()
            ->assertSee('Levantar sanción');

        $this->actingAs($operador)
            ->get(route('socios.show', Socio::factory()->create()))
            ->assertOk()
            ->assertDontSee('Levantar sanción');
    }

    public function test_historial_muestra_el_levantamiento(): void
    {
        $operador = Usuario::factory()->operador()->create(['nombre_usuario' => 'op.demo']);
        $socio = Socio::factory()->sancionado()->create();
        $socio->quitarSancion($operador->id_usuario, 'Error de carga');

        $this->actingAs($operador)
            ->get(route('socios.show', $socio))
            ->assertSee('Levantada')
            ->assertSee('Error de carga')
            ->assertSee('op.demo');
    }
}
