<?php

namespace Tests\Feature\Api;

use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\SolicitudRenovacion;
use App\Models\Usuario;
use App\Services\SolicitudRenovacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Préstamos y solicitudes de renovación del socio por la API (docs/api-contrato.md, 6).
 */
class PrestamoApiTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::factory()->socio()->create()->fresh();
        $this->token = $this->usuario->createToken('prueba')->plainTextToken;
    }

    public function test_sin_token_no_hay_prestamos(): void
    {
        $this->getJson('/api/v1/prestamos')->assertUnauthorized()->assertJsonPath('codigo', 'no_autenticado');
    }

    public function test_lista_sus_prestamos_activos_del_que_vence_antes(): void
    {
        $tarde = $this->prestamo(['fecha_vencimiento' => now()->addDays(6)->setTime(18, 0)]);
        $pronto = $this->prestamo(['fecha_vencimiento' => now()->addDays(2)->setTime(18, 0)]);
        $this->prestamo(['estado' => Prestamo::ESTADO_DEVUELTO, 'fecha_devolucion' => now()]);
        Prestamo::factory()->create(); // de otro socio

        $this->api()->getJson('/api/v1/prestamos')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_prestamo', $pronto->id_prestamo)
            ->assertJsonPath('data.1.id_prestamo', $tarde->id_prestamo)
            ->assertJsonPath('data.0.vencido', false)
            ->assertJsonStructure([
                'data' => [['libro' => ['id_libro', 'titulo', 'autor'], 'ejemplar' => ['codigo_ejemplar'], 'solicitud_renovacion']],
                'meta' => ['current_page', 'last_page', 'total'],
            ]);
    }

    public function test_un_prestamo_vencido_se_informa_como_tal(): void
    {
        $this->prestamo(['fecha_retiro' => now()->subDays(15), 'fecha_vencimiento' => now()->subDays(2)->setTime(18, 0)]);

        $this->api()->getJson('/api/v1/prestamos')
            ->assertJsonPath('data.0.vencido', true)
            ->assertJsonPath('data.0.estado', Prestamo::ESTADO_ACTIVO);
    }

    public function test_el_historial_trae_solo_sus_devueltos(): void
    {
        $this->prestamo();
        $devuelto = $this->prestamo(['estado' => Prestamo::ESTADO_DEVUELTO, 'fecha_devolucion' => now()]);
        Prestamo::factory()->create(['estado' => Prestamo::ESTADO_DEVUELTO, 'fecha_devolucion' => now()]);

        $this->api()->getJson('/api/v1/prestamos?estado=devueltos')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_prestamo', $devuelto->id_prestamo);
    }

    public function test_un_estado_desconocido_es_un_error_de_validacion(): void
    {
        $this->api()->getJson('/api/v1/prestamos?estado=historial')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['estado'], 'errores');
    }

    public function test_el_prestamo_de_otro_socio_responde_como_inexistente(): void
    {
        $ajeno = Prestamo::factory()->create();

        $respuestaAjeno = $this->api()->getJson("/api/v1/prestamos/{$ajeno->id_prestamo}")->assertNotFound();
        $respuestaInexistente = $this->api()->getJson('/api/v1/prestamos/999999')->assertNotFound();

        // No se puede distinguir uno de otro: no confirma que el préstamo existe.
        $this->assertSame($respuestaInexistente->json(), $respuestaAjeno->json());
    }

    public function test_consulta_su_propio_prestamo(): void
    {
        $propio = $this->prestamo();

        $this->api()->getJson("/api/v1/prestamos/{$propio->id_prestamo}")
            ->assertOk()
            ->assertJsonPath('data.id_prestamo', $propio->id_prestamo)
            ->assertJsonPath('data.solicitud_renovacion', null);
    }

    public function test_pedir_la_renovacion_no_renueva(): void
    {
        $prestamo = $this->prestamo();
        $vencimiento = $prestamo->fecha_vencimiento->toIso8601String();

        $this->solicitar($prestamo)
            ->assertCreated()
            ->assertJsonPath('data.estado', SolicitudRenovacion::ESTADO_PENDIENTE)
            ->assertJsonPath('data.id_prestamo', $prestamo->id_prestamo);

        $prestamo->refresh();
        $this->assertFalse((bool) $prestamo->renovado);
        $this->assertSame($vencimiento, $prestamo->fecha_vencimiento->toIso8601String());

        // El préstamo muestra la solicitud en curso.
        $this->api()->getJson("/api/v1/prestamos/{$prestamo->id_prestamo}")
            ->assertJsonPath('data.solicitud_renovacion.estado', SolicitudRenovacion::ESTADO_PENDIENTE);
    }

    public function test_no_se_puede_pedir_la_renovacion_de_un_prestamo_ajeno(): void
    {
        $ajeno = Prestamo::factory()->create();

        $this->solicitar($ajeno)->assertNotFound();

        $this->assertDatabaseCount('solicitudes_renovacion', 0);
    }

    public function test_un_segundo_pedido_sobre_el_mismo_prestamo_se_rechaza(): void
    {
        $prestamo = $this->prestamo();

        $this->solicitar($prestamo)->assertCreated();
        $this->solicitar($prestamo)
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio')
            ->assertJsonPath('motivos.0', 'Ya hay una solicitud de renovación pendiente para este préstamo.');

        $this->assertDatabaseCount('solicitudes_renovacion', 1);
    }

    public function test_un_prestamo_ya_renovado_no_se_puede_pedir(): void
    {
        $this->solicitar($this->prestamo(['renovado' => true]))
            ->assertStatus(409)
            ->assertJsonPath('motivos.0', 'Este préstamo ya fue renovado anteriormente.');
    }

    public function test_un_socio_sancionado_no_puede_pedir_la_renovacion(): void
    {
        $this->usuario->socio->forceFill(['sancionado' => true, 'sanciones_acumuladas' => 1])->save();

        $this->solicitar($this->prestamo())
            ->assertStatus(409)
            ->assertJsonPath('motivos.0', 'El socio está sancionado y no puede renovar préstamos.');
    }

    public function test_un_socio_suspendido_no_puede_pedir_la_renovacion(): void
    {
        $this->usuario->socio->forceFill([
            'sancionado' => true,
            'sanciones_acumuladas' => 3,
            'suspendido_hasta' => now()->addDays(10),
        ])->save();

        $this->solicitar($this->prestamo())
            ->assertStatus(409)
            ->assertJsonPath('motivos.0', fn (string $motivo) => str_contains($motivo, 'suspendida'));
    }

    public function test_con_otro_prestamo_vencido_no_puede_pedir_la_renovacion(): void
    {
        $this->prestamo(['fecha_retiro' => now()->subDays(15), 'fecha_vencimiento' => now()->subDays(2)->setTime(18, 0)]);

        $this->solicitar($this->prestamo())
            ->assertStatus(409)
            ->assertJsonPath('motivos.0', 'El socio tiene otros préstamos vencidos sin devolver.');
    }

    public function test_si_lo_sancionan_despues_de_pedir_la_aprobacion_se_rechaza(): void
    {
        $prestamo = $this->prestamo();
        $this->solicitar($prestamo)->assertCreated();

        $this->usuario->socio->forceFill(['sancionado' => true, 'sanciones_acumuladas' => 1])->save();

        $this->expectExceptionMessage('El socio está sancionado y no puede renovar préstamos.');

        app(SolicitudRenovacionService::class)->aprobar(
            SolicitudRenovacion::firstOrFail(),
            Usuario::factory()->operador()->create()->id_usuario,
        );
    }

    public function test_el_prestamo_muestra_por_que_rechazaron_la_renovacion(): void
    {
        $prestamo = $this->prestamo();
        $this->solicitar($prestamo)->assertCreated();

        app(SolicitudRenovacionService::class)->rechazar(
            SolicitudRenovacion::firstOrFail(),
            Usuario::factory()->operador()->create()->id_usuario,
            'Hay otro socio esperando este libro.',
        );

        $this->api()->getJson("/api/v1/prestamos/{$prestamo->id_prestamo}")
            ->assertJsonPath('data.solicitud_renovacion.estado', SolicitudRenovacion::ESTADO_RECHAZADA)
            ->assertJsonPath('data.solicitud_renovacion.motivo_resolucion', 'Hay otro socio esperando este libro.');

        // Se pide una sola vez: después del rechazo, la API no acepta otro pedido.
        $this->solicitar($prestamo)
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio')
            ->assertJsonPath('motivos.0', fn (string $motivo) => str_contains($motivo, 'ya rechazó'));

        $this->assertDatabaseCount('solicitudes_renovacion', 1);
    }

    public function test_lista_solo_sus_solicitudes(): void
    {
        $this->solicitar($this->prestamo())->assertCreated();
        SolicitudRenovacion::create([
            'id_prestamo' => ($ajeno = Prestamo::factory()->create())->id_prestamo,
            'id_socio' => $ajeno->id_socio,
        ]);

        $this->api()->getJson('/api/v1/solicitudes-renovacion')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_socio', $this->usuario->id_socio);
    }

    public function test_a_un_socio_sancionado_no_se_le_ofrece_ni_acepta_pedir_la_renovacion(): void
    {
        $prestamo = $this->prestamo();
        $this->usuario->socio->forceFill(['sancionado' => true, 'sanciones_acumuladas' => 1])->save();

        // El portal y la aplicación no ofrecen el botón con este dato de GET /cuenta
        // (resources/js/comun/portal.js), y la API rechaza el pedido igual.
        $this->api()->getJson('/api/v1/cuenta')
            ->assertJsonPath('data.socio.estado_cuenta.sancionado', true);

        $this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/solicitudes-renovacion")
            ->assertStatus(409)
            ->assertJsonPath('mensaje', 'El socio está sancionado y no puede renovar préstamos.');
    }

    // --- Ayudas -----------------------------------------------------------------

    private function api(): static
    {
        return $this->withToken($this->token);
    }

    private function prestamo(array $atributos = []): Prestamo
    {
        return Prestamo::factory()->create([
            'id_socio' => $this->usuario->id_socio,
            'id_ejemplar' => Ejemplar::factory()->prestado(),
            ...$atributos,
        ])->fresh();
    }

    private function solicitar(Prestamo $prestamo): TestResponse
    {
        return $this->api()->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/solicitudes-renovacion");
    }
}
