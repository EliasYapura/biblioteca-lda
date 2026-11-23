<?php

namespace Tests\Feature\Api;

use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\SolicitudRenovacion;
use App\Models\Usuario;
use App\Services\SolicitudRenovacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Préstamos, reservas y solicitudes como recursos compartidos: lo que hace el personal
 * por la API y lo que el socio no puede hacer (docs/api-contrato.md, 9 y 10).
 */
class GestionCirculacionApiTest extends TestCase
{
    use RefreshDatabase;

    // --- Préstamos ---------------------------------------------------------------

    public function test_el_personal_ve_los_prestamos_de_todos_los_socios_con_su_socio(): void
    {
        $uno = Prestamo::factory()->create();
        $otro = Prestamo::factory()->create();
        Prestamo::factory()->devuelto()->create();

        $this->comoPersonal()->getJson('/api/v1/prestamos')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.socio.id_socio', $uno->id_socio)
            ->assertJsonPath('data.1.socio.id_socio', $otro->id_socio)
            ->assertJsonStructure(['data' => [['socio' => ['apellido', 'nombres', 'dni']]]]);
    }

    public function test_los_informes_son_filtros_del_listado_de_prestamos(): void
    {
        // A media mañana: el préstamo que vence hoy a las 18:00 todavía no está vencido.
        $this->travelTo(today()->setTime(10, 0));

        $socio = Socio::factory()->create(['apellido' => 'Figueroa']);
        $vencido = Prestamo::factory()->vencido()->create(['id_socio' => $socio]);
        $hoy = Prestamo::factory()->create(['fecha_vencimiento' => today()->setTime(18, 0)]);
        $libro = Libro::factory()->create(['titulo' => 'Compiladores']);
        $delLibro = Prestamo::factory()->create(['id_ejemplar' => Ejemplar::factory()->for($libro)->prestado()]);

        $this->comoPersonal()->getJson('/api/v1/prestamos?estado=vencidos')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_prestamo', $vencido->id_prestamo);
        $this->getJson('/api/v1/prestamos?vence='.today()->toDateString())
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_prestamo', $hoy->id_prestamo);
        $this->getJson('/api/v1/prestamos?socio=figue')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_prestamo', $vencido->id_prestamo);
        $this->getJson('/api/v1/prestamos?id_socio='.$socio->id_socio)
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/prestamos?libro=compila')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_prestamo', $delLibro->id_prestamo);
    }

    public function test_el_socio_no_amplia_su_listado_con_el_filtro_de_socio(): void
    {
        $usuario = Usuario::factory()->socio()->create();
        Prestamo::factory()->create(['id_socio' => $usuario->id_socio]);
        $ajeno = Prestamo::factory()->create();

        $this->como($usuario)->getJson('/api/v1/prestamos?id_socio='.$ajeno->id_socio)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_socio', $usuario->id_socio);
    }

    public function test_el_personal_registra_un_prestamo_en_el_mostrador(): void
    {
        $socio = Socio::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        $respuesta = $this->comoPersonal()->postJson('/api/v1/prestamos', [
            'id_socio' => $socio->id_socio,
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'tipo' => Prestamo::TIPO_NORMAL,
        ])->assertCreated()->assertJsonPath('data.estado', Prestamo::ESTADO_ACTIVO);

        $respuesta->assertHeader('Location', route('api.prestamos.show', $respuesta->json('data.id_prestamo')));
        $this->assertSame(Ejemplar::ESTADO_PRESTADO, $ejemplar->fresh()->estado);
    }

    public function test_el_limite_de_prestamos_vale_tambien_por_la_api(): void
    {
        $socio = Socio::factory()->create();
        Prestamo::factory()->count(3)->create(['id_socio' => $socio]);

        $this->comoPersonal()->postJson('/api/v1/prestamos', [
            'id_socio' => $socio->id_socio,
            'id_ejemplar' => Ejemplar::factory()->create()->id_ejemplar,
            'tipo' => Prestamo::TIPO_NORMAL,
        ])->assertStatus(409)->assertJsonPath('codigo', 'regla_negocio');
    }

    public function test_devolver_fuera_de_termino_informa_la_sancion(): void
    {
        $prestamo = Prestamo::factory()->vencido()->create();

        $this->comoPersonal()->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/devolucion", ['observacion' => 'Tapa gastada'])
            ->assertOk()
            ->assertJsonPath('data.estado', Prestamo::ESTADO_DEVUELTO)
            ->assertJsonPath('meta.sancion_registrada', true);

        $this->assertTrue($prestamo->socio->fresh()->sancionado);

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/devolucion")
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio');
    }

    public function test_el_personal_renueva_en_el_mostrador_una_sola_vez(): void
    {
        $prestamo = Prestamo::factory()->create(['fecha_retiro' => now()->subDays(2)]);

        $this->comoPersonal()->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/renovacion")
            ->assertOk()
            ->assertJsonPath('data.renovado', true);

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/renovacion")->assertStatus(409);
    }

    public function test_el_socio_no_registra_ni_devuelve_prestamos(): void
    {
        $usuario = Usuario::factory()->socio()->create();
        $propio = Prestamo::factory()->create(['id_socio' => $usuario->id_socio]);

        $this->como($usuario)->postJson('/api/v1/prestamos', [
            'id_socio' => $usuario->id_socio,
            'id_ejemplar' => Ejemplar::factory()->create()->id_ejemplar,
            'tipo' => Prestamo::TIPO_NORMAL,
        ])->assertForbidden()->assertJsonPath('codigo', 'prohibido');

        $this->postJson("/api/v1/prestamos/{$propio->id_prestamo}/devolucion")->assertForbidden();
        $this->postJson("/api/v1/prestamos/{$propio->id_prestamo}/renovacion")->assertForbidden();
    }

    public function test_el_personal_no_pide_renovaciones_en_nombre_del_socio(): void
    {
        $prestamo = Prestamo::factory()->create();

        $this->comoPersonal()->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/solicitudes-renovacion")
            ->assertForbidden();
    }

    // --- Reservas ----------------------------------------------------------------

    public function test_el_personal_ve_todas_las_reservas_y_filtra_las_del_dia(): void
    {
        $hoy = Reserva::factory()->create(['fecha_inicio' => today(), 'fecha_fin' => today()->addDays(3)]);
        Reserva::factory()->create();

        $this->comoPersonal()->getJson('/api/v1/reservas')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['socio' => ['apellido']]]]);

        $this->getJson('/api/v1/reservas?estado=pendientes&retiro='.today()->toDateString())
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_reserva', $hoy->id_reserva);
    }

    public function test_el_personal_reserva_para_un_socio_con_sus_fechas(): void
    {
        $socio = Socio::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        $this->comoPersonal()->postJson('/api/v1/reservas', [
            'id_socio' => $socio->id_socio,
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => today()->toDateString(),
            'fecha_fin' => today()->addDays(5)->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('data.id_socio', $socio->id_socio)
            ->assertJsonPath('data.fecha_fin', today()->addDays(5)->toDateString())
            ->assertHeader('Location');

        $this->postJson('/api/v1/reservas', [
            'id_ejemplar' => Ejemplar::factory()->create()->id_ejemplar,
            'fecha_inicio' => today()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['id_socio', 'fecha_fin'], 'errores');
    }

    public function test_el_socio_no_puede_reservar_a_nombre_de_otro(): void
    {
        $usuario = Usuario::factory()->socio()->create();

        $this->como($usuario)->postJson('/api/v1/reservas', [
            'id_socio' => Socio::factory()->create()->id_socio,
            'id_ejemplar' => Ejemplar::factory()->create()->id_ejemplar,
            'fecha_inicio' => today()->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['id_socio'], 'errores');
    }

    public function test_el_personal_cancela_una_reserva_dejando_el_motivo(): void
    {
        $reserva = Reserva::factory()->create();

        $this->comoPersonal()->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo'], 'errores');

        $this->postJson("/api/v1/reservas/{$reserva->id_reserva}/cancelacion", ['motivo' => 'El socio avisó que no viene'])
            ->assertOk()
            ->assertJsonPath('data.estado', Reserva::ESTADO_CANCELADA)
            ->assertJsonPath('data.motivo_cancelacion', 'El socio avisó que no viene');
    }

    public function test_el_socio_no_cancela_reservas_ajenas(): void
    {
        $ajena = Reserva::factory()->create();

        $this->como(Usuario::factory()->socio()->create())
            ->postJson("/api/v1/reservas/{$ajena->id_reserva}/cancelacion")
            ->assertNotFound()
            ->assertJsonPath('codigo', 'no_encontrado');

        $this->assertSame(Reserva::ESTADO_PENDIENTE, $ajena->fresh()->estado);
    }

    public function test_al_registrar_el_retiro_la_reserva_pasa_a_prestamo(): void
    {
        $reserva = Reserva::factory()->create(['fecha_inicio' => today(), 'fecha_fin' => today()->addDays(5)]);

        $respuesta = $this->comoPersonal()->postJson("/api/v1/reservas/{$reserva->id_reserva}/ejecucion")
            ->assertCreated()
            ->assertJsonPath('data.id_reserva', $reserva->id_reserva)
            ->assertJsonPath('data.estado', Prestamo::ESTADO_ACTIVO);

        $respuesta->assertHeader('Location', route('api.prestamos.show', $respuesta->json('data.id_prestamo')));
        $this->assertSame(Reserva::ESTADO_EJECUTADA, $reserva->fresh()->estado);
    }

    public function test_con_prestamos_vencidos_el_retiro_cancela_la_reserva(): void
    {
        $reserva = Reserva::factory()->create(['fecha_inicio' => today(), 'fecha_fin' => today()->addDays(5)]);
        Prestamo::factory()->vencido()->create(['id_socio' => $reserva->id_socio]);

        $this->comoPersonal()->postJson("/api/v1/reservas/{$reserva->id_reserva}/ejecucion")
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio');

        $this->assertSame(Reserva::ESTADO_CANCELADA, $reserva->fresh()->estado);
    }

    public function test_el_socio_no_registra_el_retiro_de_su_propia_reserva(): void
    {
        $usuario = Usuario::factory()->socio()->create();
        $propia = Reserva::factory()->create(['id_socio' => $usuario->id_socio]);

        $this->como($usuario)->postJson("/api/v1/reservas/{$propia->id_reserva}/ejecucion")->assertForbidden();
    }

    // --- Solicitudes de renovación -----------------------------------------------

    public function test_la_bandeja_del_personal_trae_las_pendientes_por_orden_de_llegada(): void
    {
        $primera = $this->solicitud(now()->subHours(3));
        $segunda = $this->solicitud(now()->subHour());

        $this->comoPersonal()->getJson('/api/v1/solicitudes-renovacion?estado=pendiente')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_solicitud', $primera->id_solicitud)
            ->assertJsonPath('data.1.id_solicitud', $segunda->id_solicitud)
            ->assertJsonStructure(['data' => [['prestamo' => ['fecha_vencimiento', 'libro' => ['titulo'], 'socio' => ['apellido']]]]]);
    }

    public function test_el_socio_solo_ve_sus_solicitudes(): void
    {
        $propia = $this->solicitud(now());
        $this->solicitud(now());
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_SOCIO, 'id_socio' => $propia->id_socio]);

        $this->como($usuario)->getJson('/api/v1/solicitudes-renovacion')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_solicitud', $propia->id_solicitud);
    }

    public function test_aprobar_una_solicitud_renueva_el_prestamo(): void
    {
        $solicitud = $this->solicitud(now());

        $this->comoPersonal()->postJson("/api/v1/solicitudes-renovacion/{$solicitud->id_solicitud}/aprobacion")
            ->assertOk()
            ->assertJsonPath('data.estado', SolicitudRenovacion::ESTADO_APROBADA)
            ->assertJsonPath('data.prestamo.renovado', true);

        $this->postJson("/api/v1/solicitudes-renovacion/{$solicitud->id_solicitud}/rechazo", ['motivo' => 'Ya estaba resuelta'])
            ->assertStatus(409);
    }

    public function test_rechazar_una_solicitud_exige_el_motivo(): void
    {
        $solicitud = $this->solicitud(now());

        $this->comoPersonal()->postJson("/api/v1/solicitudes-renovacion/{$solicitud->id_solicitud}/rechazo")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo'], 'errores');

        $this->postJson("/api/v1/solicitudes-renovacion/{$solicitud->id_solicitud}/rechazo", ['motivo' => 'Hay otro socio esperando el libro'])
            ->assertOk()
            ->assertJsonPath('data.estado', SolicitudRenovacion::ESTADO_RECHAZADA)
            ->assertJsonPath('data.motivo_resolucion', 'Hay otro socio esperando el libro');
    }

    public function test_las_resueltas_traen_quien_las_resolvio_solo_para_el_personal(): void
    {
        $pendiente = $this->solicitud(now()->subDay());
        $resuelta = $this->solicitud(now()->subDays(2));
        $operador = Usuario::factory()->operador()->create(['nombre_usuario' => 'operador.turno']);
        app(SolicitudRenovacionService::class)->rechazar($resuelta, $operador->id_usuario, 'Otro socio espera el libro');

        $this->como($operador)->getJson('/api/v1/solicitudes-renovacion?estado=resueltas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_solicitud', $resuelta->id_solicitud)
            ->assertJsonPath('data.0.resuelta_por', 'operador.turno')
            ->assertJsonStructure(['data' => [['prestamo' => ['ejemplar' => ['codigo_ejemplar']]]]]);

        $socio = Usuario::factory()->create(['rol' => Usuario::ROL_SOCIO, 'id_socio' => $resuelta->id_socio]);
        $this->como($socio)->getJson('/api/v1/solicitudes-renovacion?estado=resueltas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.resuelta_por');

        $this->assertNotSame($pendiente->id_solicitud, $resuelta->id_solicitud);
    }

    public function test_el_socio_no_resuelve_solicitudes(): void
    {
        $solicitud = $this->solicitud(now());
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_SOCIO, 'id_socio' => $solicitud->id_socio]);

        $this->como($usuario)->postJson("/api/v1/solicitudes-renovacion/{$solicitud->id_solicitud}/aprobacion")
            ->assertForbidden();
    }

    // --- Ayudas -----------------------------------------------------------------

    private function comoPersonal(): static
    {
        return $this->como(Usuario::factory()->operador()->create());
    }

    private function como(Usuario $usuario): static
    {
        // Entre pedidos del mismo test, el guard conserva el usuario del primero: se
        // olvida para que el pedido siguiente se autentique con el token nuevo.
        $this->app['auth']->forgetGuards();

        return $this->withToken($usuario->createToken('prueba')->plainTextToken);
    }

    private function solicitud(\DateTimeInterface $cuando): SolicitudRenovacion
    {
        $this->travelTo($cuando);
        $solicitud = app(SolicitudRenovacionService::class)->solicitar(Prestamo::factory()->create());
        $this->travelBack();

        return $solicitud;
    }
}
