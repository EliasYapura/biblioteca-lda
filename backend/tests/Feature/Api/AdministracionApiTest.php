<?php

namespace Tests\Feature\Api;

use App\Models\Configuracion;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Models\SolicitudRenovacion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Panel del personal y configuración por la API (docs/api-contrato.md, secciones 5 y 11.2).
 */
class AdministracionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_panel_trae_los_indicadores_y_lo_que_vence_hoy(): void
    {
        // Antes de las 18:00, un préstamo que vence hoy todavía no está vencido.
        $this->travelTo(today()->setTime(10, 0));

        Socio::factory()->inactivo()->create();
        Libro::factory()->create(['activo' => false]);
        $hoy = Prestamo::factory()->create(['fecha_vencimiento' => today()->setTime(18, 0)]);
        Prestamo::factory()->vencido()->create();
        Prestamo::factory()->devuelto()->create();
        SolicitudRenovacion::create(['id_prestamo' => $hoy->id_prestamo, 'id_socio' => $hoy->id_socio]);

        $this->como(Usuario::factory()->operador()->create())->getJson('/api/v1/panel')
            ->assertOk()
            ->assertJsonPath('data.socios_activos', 3)
            ->assertJsonPath('data.libros_activos', 3)
            ->assertJsonPath('data.prestamos_activos', 2)
            ->assertJsonPath('data.prestamos_vencidos', 1)
            ->assertJsonPath('data.solicitudes_pendientes', 1)
            ->assertJsonCount(1, 'data.vencen_hoy')
            ->assertJsonPath('data.vencen_hoy.0.id_prestamo', $hoy->id_prestamo)
            ->assertJsonStructure(['data' => ['vencen_hoy' => [['libro' => ['titulo'], 'socio' => ['apellido']]]]]);
    }

    public function test_el_socio_no_ve_el_panel_del_personal(): void
    {
        $this->como(Usuario::factory()->socio()->create())->getJson('/api/v1/panel')->assertForbidden();
    }

    public function test_consulta_y_modifica_un_plazo_sin_tocar_el_otro(): void
    {
        $admin = Usuario::factory()->administrador()->create();

        $this->como($admin)->getJson('/api/v1/configuracion')
            ->assertOk()
            ->assertJsonPath('data.suspension_dias', Configuracion::diasDeSuspension())
            ->assertJsonPath('data.novedad_dias', Configuracion::diasDeNovedad());
        $novedad = Configuracion::diasDeNovedad();

        $this->patchJson('/api/v1/configuracion', ['suspension_dias' => 20])
            ->assertOk()
            ->assertJsonPath('data.suspension_dias', 20)
            ->assertJsonPath('data.novedad_dias', $novedad);
    }

    public function test_la_configuracion_valida_los_limites(): void
    {
        $this->como(Usuario::factory()->administrador()->create())->patchJson('/api/v1/configuracion', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['suspension_dias', 'novedad_dias'], 'errores');

        $this->patchJson('/api/v1/configuracion', ['novedad_dias' => 0, 'suspension_dias' => 400])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['suspension_dias', 'novedad_dias'], 'errores');
    }

    public function test_el_operador_no_cambia_la_configuracion(): void
    {
        $this->como(Usuario::factory()->operador()->create())->patchJson('/api/v1/configuracion', ['suspension_dias' => 20])
            ->assertForbidden();

        $this->assertNotSame(20, Configuracion::diasDeSuspension());
    }

    private function como(Usuario $usuario): static
    {
        return $this->withToken($usuario->createToken('prueba')->plainTextToken);
    }
}
