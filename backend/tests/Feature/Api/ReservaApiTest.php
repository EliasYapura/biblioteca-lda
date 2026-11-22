<?php

namespace Tests\Feature\Api;

use App\Http\Requests\Api\CancelarReservaApiRequest;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Usuario;
use App\Support\DiasHabiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Reservas del socio por la API (docs/api-contrato.md, sección 7).
 */
class ReservaApiTest extends TestCase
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

    public function test_reserva_un_ejemplar_disponible(): void
    {
        $ejemplar = $this->ejemplarDisponible();
        $retiro = $this->diaDeRetiro();

        $this->reservar($ejemplar, $retiro)
            ->assertCreated()
            ->assertJsonPath('data.estado', Reserva::ESTADO_PENDIENTE)
            ->assertJsonPath('data.fecha_inicio', $retiro)
            ->assertJsonPath('data.ejemplar.id_ejemplar', $ejemplar->id_ejemplar)
            ->assertJsonPath('data.libro.id_libro', $ejemplar->id_libro);

        $this->assertSame(Ejemplar::ESTADO_RESERVADO, $ejemplar->fresh()->estado);
    }

    public function test_la_fecha_de_fin_la_calcula_el_servidor(): void
    {
        $retiro = $this->diaDeRetiro();
        $esperada = DiasHabiles::calcularFechaVencimiento(Carbon::parse($retiro))->toDateString();

        $ejemplar = $this->ejemplarDisponible();

        // El socio no puede mandar la fecha de fin: la calcula el servidor.
        $this->api()->postJson('/api/v1/reservas', [
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => $retiro,
            'fecha_fin' => '2099-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors(['fecha_fin'], 'errores');

        $this->api()->postJson('/api/v1/reservas', [
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => $retiro,
        ])->assertCreated()->assertJsonPath('data.fecha_fin', $esperada);
    }

    public function test_reservar_dos_veces_el_mismo_libro_no_duplica_la_reserva(): void
    {
        $libro = Libro::factory()->create();
        $primero = $this->ejemplarDisponible($libro);
        $segundo = $this->ejemplarDisponible($libro);

        $this->reservar($primero)->assertCreated();
        $this->reservar($segundo)
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'regla_negocio')
            ->assertJsonFragment(['El socio ya tiene una reserva pendiente de este libro.']);

        $this->assertDatabaseCount('reservas', 1);
    }

    public function test_un_ejemplar_que_ya_no_esta_disponible_se_rechaza_con_el_motivo(): void
    {
        $ejemplar = Ejemplar::factory()->prestado()->create();

        $this->reservar($ejemplar)
            ->assertStatus(409)
            ->assertJsonFragment(['El ejemplar no está disponible en el rango de fechas seleccionado.']);
    }

    public function test_un_socio_suspendido_no_puede_reservar(): void
    {
        $this->usuario->socio->forceFill([
            'sancionado' => true,
            'sanciones_acumuladas' => 3,
            'suspendido_hasta' => now()->addDays(10),
        ])->save();

        $this->reservar($this->ejemplarDisponible())
            ->assertStatus(409)
            ->assertJsonPath('motivos.0', fn (string $motivo) => str_contains($motivo, 'suspendida'));
    }

    public function test_valida_el_ejemplar_y_la_fecha(): void
    {
        $this->api()->postJson('/api/v1/reservas', [
            'id_ejemplar' => 999999,
            'fecha_inicio' => today()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_ejemplar', 'fecha_inicio'], 'errores');
    }

    public function test_lista_sus_reservas_pendientes_y_su_historial(): void
    {
        $pendiente = $this->reserva();
        $cancelada = $this->reserva(['estado' => Reserva::ESTADO_CANCELADA, 'fecha_cancelacion' => now()]);
        $this->reservaDeOtro();

        $this->api()->getJson('/api/v1/reservas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_reserva', $pendiente->id_reserva);

        $this->api()->getJson('/api/v1/reservas?estado=finalizadas')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_reserva', $cancelada->id_reserva);
    }

    public function test_una_reserva_pendiente_sin_retirar_se_informa_vencida(): void
    {
        $this->reserva(['fecha_inicio' => today()->subDays(3), 'fecha_fin' => today()->addDays(4)]);

        $this->api()->getJson('/api/v1/reservas')
            ->assertJsonPath('data.0.vencida', true)
            ->assertJsonPath('data.0.estado', Reserva::ESTADO_PENDIENTE);
    }

    public function test_la_reserva_de_otro_socio_responde_como_inexistente(): void
    {
        $ajena = $this->reservaDeOtro();

        $this->api()->getJson("/api/v1/reservas/{$ajena->id_reserva}")->assertNotFound();
    }

    public function test_cancela_su_reserva_y_el_ejemplar_vuelve_a_estar_disponible(): void
    {
        $ejemplar = $this->ejemplarDisponible();
        $id = $this->reservar($ejemplar)->json('data.id_reserva');

        $this->api()->postJson("/api/v1/reservas/{$id}/cancelacion")
            ->assertOk()
            ->assertJsonPath('data.estado', Reserva::ESTADO_CANCELADA)
            ->assertJsonPath('data.motivo_cancelacion', CancelarReservaApiRequest::MOTIVO_POR_DEFECTO);

        $this->assertSame(Ejemplar::ESTADO_DISPONIBLE, $ejemplar->fresh()->estado);
    }

    public function test_el_motivo_de_cancelacion_es_opcional_pero_se_guarda(): void
    {
        $id = $this->reservar($this->ejemplarDisponible())->json('data.id_reserva');

        $this->api()->postJson("/api/v1/reservas/{$id}/cancelacion", ['motivo' => 'Lo conseguí prestado.'])
            ->assertJsonPath('data.motivo_cancelacion', 'Lo conseguí prestado.');
    }

    public function test_no_puede_cancelar_la_reserva_de_otro_socio(): void
    {
        $ajena = $this->reservaDeOtro();

        $this->api()->postJson("/api/v1/reservas/{$ajena->id_reserva}/cancelacion")->assertNotFound();

        $this->assertSame(Reserva::ESTADO_PENDIENTE, $ajena->fresh()->estado);
    }

    public function test_no_se_cancela_una_reserva_que_ya_no_esta_pendiente(): void
    {
        $id = $this->reservar($this->ejemplarDisponible())->json('data.id_reserva');

        $this->api()->postJson("/api/v1/reservas/{$id}/cancelacion")->assertOk();
        $this->api()->postJson("/api/v1/reservas/{$id}/cancelacion")
            ->assertStatus(409)
            ->assertJsonPath('motivos.0', 'Solo se pueden cancelar reservas pendientes.');
    }

    public function test_un_prestamo_vencido_impide_reservar(): void
    {
        Prestamo::factory()->vencido()->create(['id_socio' => $this->usuario->id_socio]);

        $this->reservar($this->ejemplarDisponible())
            ->assertStatus(409)
            ->assertJsonFragment(['El socio tiene préstamos vencidos sin devolver.']);
    }

    // --- Ayudas -----------------------------------------------------------------

    private function api(): static
    {
        return $this->withToken($this->token);
    }

    /**
     * Pasado mañana: la reserva exige retirar, como mínimo, mañana.
     */
    private function diaDeRetiro(): string
    {
        return today()->addDays(2)->toDateString();
    }

    private function ejemplarDisponible(?Libro $libro = null): Ejemplar
    {
        return Ejemplar::factory()
            ->for($libro ?? Libro::factory())
            ->estado(Ejemplar::ESTADO_DISPONIBLE)
            ->create()
            ->fresh();
    }

    private function reservar(Ejemplar $ejemplar, ?string $retiro = null): TestResponse
    {
        return $this->api()->postJson('/api/v1/reservas', [
            'id_ejemplar' => $ejemplar->id_ejemplar,
            'fecha_inicio' => $retiro ?? $this->diaDeRetiro(),
        ]);
    }

    private function reserva(array $atributos = []): Reserva
    {
        return Reserva::factory()->create([
            'id_socio' => $this->usuario->id_socio,
            ...$atributos,
        ])->fresh();
    }

    private function reservaDeOtro(): Reserva
    {
        return Reserva::factory()->create()->fresh();
    }
}
