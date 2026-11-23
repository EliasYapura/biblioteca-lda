<?php

namespace Tests\Feature;

use App\Exceptions\ReglaNegocioException;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Models\SolicitudRenovacion;
use App\Models\Usuario;
use App\Services\SolicitudRenovacionService;
use App\Support\DiasHabiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Renovación con aprobación del personal.
 *
 * Corrección sobre la Etapa 2: cuando el socio pide renovar desde su cuenta, la
 * renovación no se aplica sola. Queda una solicitud pendiente que un operador o un
 * administrador aprueba o rechaza.
 */
class SolicitudRenovacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_socio_solicita_y_el_prestamo_no_se_renueva(): void
    {
        [$usuarioSocio, $prestamo] = $this->socioConPrestamo();

        $this->actingAs($usuarioSocio)
            ->post(route('portal.prestamos.renovacion.solicitar', $prestamo))
            ->assertRedirect(route('portal.prestamos'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('solicitudes_renovacion', [
            'id_prestamo' => $prestamo->id_prestamo,
            'estado' => SolicitudRenovacion::ESTADO_PENDIENTE,
        ]);

        // Lo esencial de la corrección: pedir no renueva.
        $this->assertFalse($prestamo->fresh()->renovado);
    }

    public function test_no_se_puede_solicitar_dos_veces_el_mismo_prestamo(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $servicio = app(SolicitudRenovacionService::class);

        $servicio->solicitar($prestamo);

        $this->expectException(ReglaNegocioException::class);
        $servicio->solicitar($prestamo);
    }

    public function test_despues_de_un_rechazo_no_se_puede_volver_a_solicitar(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $servicio = app(SolicitudRenovacionService::class);
        $operador = Usuario::factory()->operador()->create();

        $servicio->rechazar($servicio->solicitar($prestamo), $operador->id_usuario, 'Otro socio espera el libro.');

        try {
            $servicio->solicitar($prestamo->fresh());
            $this->fail('Se aceptó un segundo pedido después del rechazo.');
        } catch (ReglaNegocioException $e) {
            $this->assertStringContainsString('ya rechazó', $e->getMessage());
        }

        $this->assertSame(1, SolicitudRenovacion::where('id_prestamo', $prestamo->id_prestamo)->count());
    }

    public function test_el_rechazo_no_impide_renovar_desde_el_mostrador(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $servicio = app(SolicitudRenovacionService::class);
        $operador = Usuario::factory()->operador()->create();
        $servicio->rechazar($servicio->solicitar($prestamo), $operador->id_usuario, 'Otro socio espera el libro.');

        $this->withToken($operador->createToken('web: prueba')->plainTextToken)
            ->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/renovacion")
            ->assertOk();

        $this->assertTrue($prestamo->fresh()->renovado);
    }

    public function test_el_portal_no_ofrece_pedir_de_nuevo_lo_rechazado(): void
    {
        [$usuarioSocio, $prestamo] = $this->socioConPrestamo();
        $servicio = app(SolicitudRenovacionService::class);
        $operador = Usuario::factory()->operador()->create();
        $servicio->rechazar($servicio->solicitar($prestamo), $operador->id_usuario, 'Otro socio espera el libro.');

        $this->actingAs($usuarioSocio)
            ->get(route('portal.prestamos'))
            ->assertOk()
            ->assertSee('ya rechazó la renovación')
            ->assertDontSee(route('portal.prestamos.renovacion.solicitar', $prestamo));
    }

    public function test_no_se_puede_solicitar_un_prestamo_ya_renovado(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $prestamo->forceFill(['renovado' => true])->save();

        $this->expectException(ReglaNegocioException::class);
        app(SolicitudRenovacionService::class)->solicitar($prestamo->fresh());
    }

    public function test_no_se_puede_solicitar_un_prestamo_vencido(): void
    {
        [, $prestamo] = $this->socioConPrestamo(vencido: true);

        $this->expectException(ReglaNegocioException::class);
        app(SolicitudRenovacionService::class)->solicitar($prestamo);
    }

    public function test_un_socio_no_puede_solicitar_sobre_el_prestamo_de_otro(): void
    {
        [$usuarioSocio] = $this->socioConPrestamo();
        [, $prestamoAjeno] = $this->socioConPrestamo();

        $this->actingAs($usuarioSocio)
            ->post(route('portal.prestamos.renovacion.solicitar', $prestamoAjeno))
            ->assertNotFound();

        $this->assertDatabaseMissing('solicitudes_renovacion', [
            'id_prestamo' => $prestamoAjeno->id_prestamo,
        ]);
    }

    public function test_al_aprobar_se_renueva_el_prestamo(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $solicitud = app(SolicitudRenovacionService::class)->solicitar($prestamo);
        $vencimientoOriginal = $prestamo->fecha_vencimiento;

        $this->actingAs(Usuario::factory()->operador()->create())
            ->post(route('solicitudes.aprobar', $solicitud))
            ->assertRedirect(route('solicitudes.index'))
            ->assertSessionHas('success');

        $prestamo = $prestamo->fresh();
        $this->assertTrue($prestamo->renovado);
        $this->assertTrue($prestamo->fecha_vencimiento->greaterThan($vencimientoOriginal));
        $this->assertSame(
            SolicitudRenovacion::ESTADO_APROBADA,
            $solicitud->fresh()->estado,
        );
    }

    public function test_la_bandeja_muestra_el_resultado_una_sola_vez(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $solicitud = app(SolicitudRenovacionService::class)->solicitar($prestamo);

        $pagina = $this->actingAs(Usuario::factory()->operador()->create())
            ->followingRedirects()
            ->post(route('solicitudes.aprobar', $solicitud))
            ->assertOk()
            ->getContent();

        // El layout ya muestra el título y los mensajes; la vista no los repite.
        $this->assertSame(1, substr_count($pagina, 'Renovación aprobada. El préstamo quedó renovado.'));
        $this->assertSame(1, substr_count($pagina, '>Solicitudes de renovación</h1>'));
    }

    public function test_al_rechazar_no_se_renueva_y_queda_el_motivo(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $solicitud = app(SolicitudRenovacionService::class)->solicitar($prestamo);

        $this->actingAs(Usuario::factory()->operador()->create())
            ->post(route('solicitudes.rechazar', $solicitud), [
                'motivo' => 'El ejemplar tiene una reserva pendiente de otro socio',
            ])
            ->assertRedirect(route('solicitudes.index'));

        $solicitud = $solicitud->fresh();
        $this->assertSame(SolicitudRenovacion::ESTADO_RECHAZADA, $solicitud->estado);
        $this->assertStringContainsString('reserva pendiente', $solicitud->motivo_resolucion);
        $this->assertFalse($prestamo->fresh()->renovado);
    }

    public function test_el_rechazo_exige_motivo(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $solicitud = app(SolicitudRenovacionService::class)->solicitar($prestamo);

        $this->actingAs(Usuario::factory()->operador()->create())
            ->post(route('solicitudes.rechazar', $solicitud), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->assertTrue($solicitud->fresh()->estaPendiente());
    }

    public function test_una_solicitud_resuelta_no_se_puede_volver_a_resolver(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $servicio = app(SolicitudRenovacionService::class);
        $solicitud = $servicio->solicitar($prestamo);
        $operador = Usuario::factory()->operador()->create();

        $servicio->aprobar($solicitud, $operador->id_usuario);

        $this->expectException(ReglaNegocioException::class);
        $servicio->rechazar($solicitud->fresh(), $operador->id_usuario, 'Motivo cualquiera');
    }

    public function test_aprobar_falla_si_el_prestamo_vencio_despues_de_solicitar(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        $servicio = app(SolicitudRenovacionService::class);
        $solicitud = $servicio->solicitar($prestamo);

        // Entre la solicitud y la aprobación pasó el vencimiento: la validación que
        // decide es la de la aprobación, no la del pedido.
        $prestamo->forceFill(['fecha_vencimiento' => now()->subDay()])->save();

        $this->expectException(ReglaNegocioException::class);
        $servicio->aprobar($solicitud, Usuario::factory()->operador()->create()->id_usuario);
    }

    public function test_el_socio_no_puede_entrar_a_la_bandeja_del_personal(): void
    {
        [$usuarioSocio] = $this->socioConPrestamo();

        $this->actingAs($usuarioSocio)
            ->get(route('solicitudes.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_la_bandeja_lista_las_pendientes(): void
    {
        [, $prestamo] = $this->socioConPrestamo();
        app(SolicitudRenovacionService::class)->solicitar($prestamo);

        $this->actingAs(Usuario::factory()->operador()->create())
            ->get(route('solicitudes.index'))
            ->assertOk()
            ->assertSee($prestamo->ejemplar->libro->titulo);
    }

    /**
     * Socio con su cuenta de acceso y un préstamo activo renovable.
     *
     * El retiro se fecha unos días atrás a propósito. Si el préstamo se creara hoy, su
     * vencimiento coincidiría con el que calcula la renovación —los dos salen de contar
     * 7 días hábiles desde hoy— y la prueba no podría distinguir si renovó o no.
     *
     * @return array{Usuario, Prestamo}
     */
    private function socioConPrestamo(bool $vencido = false): array
    {
        $socio = Socio::factory()->create();
        $usuario = Usuario::factory()->socio()->create(['id_socio' => $socio->id_socio]);

        $retiro = now()->subDays(4);

        $prestamo = Prestamo::factory()
            ->when(
                $vencido,
                fn ($f) => $f->vencido(),
                fn ($f) => $f->state([
                    'fecha_retiro' => $retiro,
                    'fecha_vencimiento' => DiasHabiles::calcularFechaVencimiento($retiro),
                ]),
            )
            ->create(['id_socio' => $socio->id_socio]);

        return [$usuario, $prestamo->fresh()];
    }
}
