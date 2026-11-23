<?php

namespace Tests\Feature;

use App\Models\AuditoriaSancion;
use App\Models\Configuracion;
use App\Models\Ejemplar;
use App\Models\Socio;
use App\Models\Usuario;
use App\Services\PrestamoService;
use App\Services\ReservaService;
use App\Support\DiasHabiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sanciones acumulativas y suspensión temporal.
 *
 * Corrección sobre la Etapa 2: las sanciones se cuentan y, al llegar al tope, la
 * cuenta queda suspendida por el plazo que define la administración. La suspensión
 * termina sola y entonces el contador vuelve a cero.
 */
class SuspensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_sanciones_se_acumulan(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = Socio::factory()->create();

        $socio->sancionar($operador->id_usuario, 'Primera devolución tardía');
        $this->assertSame(1, $socio->fresh()->sanciones_acumuladas);

        $socio->fresh()->sancionar($operador->id_usuario, 'Segunda devolución tardía');
        $this->assertSame(2, $socio->fresh()->sanciones_acumuladas);
    }

    public function test_con_menos_del_tope_no_hay_suspension(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = Socio::factory()->create();

        for ($i = 1; $i < Socio::SANCIONES_PARA_SUSPENDER; $i++) {
            $socio = $socio->fresh();
            $socio->sancionar($operador->id_usuario, "Sanción {$i}");
        }

        $socio = $socio->fresh();
        $this->assertFalse($socio->suspensionVigente());
        $this->assertNull($socio->suspendido_hasta);
    }

    public function test_al_llegar_al_tope_la_cuenta_queda_suspendida(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);

        $this->assertTrue($socio->suspensionVigente());
        $this->assertNotNull($socio->suspendido_hasta);
        $this->assertSame(
            Socio::SANCIONES_PARA_SUSPENDER,
            $socio->sanciones_acumuladas,
        );
    }

    public function test_la_suspension_dura_los_dias_configurados(): void
    {
        $administrador = Usuario::factory()->administrador()->create();
        Configuracion::guardar(
            Configuracion::SUSPENSION_DIAS,
            '15',
            $administrador->id_usuario,
        );

        $socio = $this->sancionarHastaElTope($administrador);

        $this->assertSame(
            now()->addDays(15)->format('d/m/Y'),
            $socio->suspendido_hasta->format('d/m/Y'),
        );
    }

    public function test_la_suspension_queda_registrada_en_la_auditoria(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);

        $this->assertDatabaseHas('auditoria_sanciones', [
            'id_socio' => $socio->id_socio,
            'accion' => AuditoriaSancion::ACCION_SUSPENSION_APLICADA,
        ]);
    }

    public function test_un_socio_suspendido_no_puede_pedir_prestado(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);

        $motivos = app(PrestamoService::class)
            ->motivosImpedimento($socio, $this->ejemplarDisponible());

        // El ejemplar está disponible: lo único que lo frena es la suspensión.
        $this->assertSame(1, count($motivos));
        $this->assertStringContainsString('suspendida', $motivos[0]);
    }

    public function test_un_socio_suspendido_no_puede_reservar(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);

        $motivos = app(ReservaService::class)->motivosImpedimento(
            $socio,
            $this->ejemplarDisponible(),
            now()->addDay(),
            DiasHabiles::calcularFechaVencimiento(now()->addDay()),
        );

        $this->assertStringContainsString('suspendida', implode(' ', $motivos));
    }

    public function test_cumplido_el_plazo_la_suspension_deja_de_tener_efecto(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);

        // Se adelanta el final del plazo, como si ya hubiera pasado.
        $socio->forceFill(['suspendido_hasta' => now()->subDay()])->save();

        $this->assertFalse($socio->fresh()->suspensionVigente());
        $this->assertSame(0, $socio->fresh()->sancionesVigentes());
    }

    public function test_al_regularizar_el_contador_vuelve_a_cero(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);
        $socio->forceFill(['suspendido_hasta' => now()->subDay()])->save();

        $socio->regularizarSuspension($operador->id_usuario);

        $socio = $socio->fresh();
        $this->assertSame(0, $socio->sanciones_acumuladas);
        $this->assertNull($socio->suspendido_hasta);
        $this->assertFalse($socio->sancionado);
        $this->assertDatabaseHas('auditoria_sanciones', [
            'id_socio' => $socio->id_socio,
            'accion' => AuditoriaSancion::ACCION_SUSPENSION_CUMPLIDA,
        ]);
    }

    public function test_cumplida_la_suspension_puede_volver_a_operar(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);
        $socio->forceFill(['suspendido_hasta' => now()->subDay()])->save();
        $socio->regularizarSuspension($operador->id_usuario);

        $motivos = app(PrestamoService::class)
            ->motivosImpedimento($socio->fresh(), $this->ejemplarDisponible());

        $this->assertEmpty($motivos, 'Impedimentos inesperados: '.implode(' | ', $motivos));
    }

    public function test_levantar_una_sancion_descuenta_del_contador(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = Socio::factory()->create();
        $socio->sancionar($operador->id_usuario, 'Devolución tardía');

        $socio->fresh()->quitarSancion($operador->id_usuario, 'Se aplicó por error');

        $this->assertSame(0, $socio->fresh()->sanciones_acumuladas);
    }

    public function test_levantar_una_sancion_libera_la_suspension(): void
    {
        $operador = Usuario::factory()->operador()->create();
        $socio = $this->sancionarHastaElTope($operador);

        // Salida para una sanción mal aplicada: al bajar del tope, la suspensión
        // pierde su fundamento.
        $socio->quitarSancion($operador->id_usuario, 'La tercera se aplicó por error');

        $socio = $socio->fresh();
        $this->assertFalse($socio->suspensionVigente());
        $this->assertNull($socio->suspendido_hasta);
    }

    public function test_el_administrador_configura_la_duracion(): void
    {
        $this->withToken(Usuario::factory()->administrador()->create()->createToken('web: prueba')->plainTextToken)
            ->patchJson('/api/v1/configuracion', ['suspension_dias' => 45, 'novedad_dias' => 30])
            ->assertOk()
            ->assertJsonPath('data.suspension_dias', 45);

        $this->assertSame(45, Configuracion::diasDeSuspension());
    }

    public function test_la_duracion_debe_ser_razonable(): void
    {
        $this->withToken(Usuario::factory()->administrador()->create()->createToken('web: prueba')->plainTextToken);

        foreach ([0, 5000] as $dias) {
            $this->patchJson('/api/v1/configuracion', ['suspension_dias' => $dias])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['suspension_dias'], 'errores');
        }
    }

    public function test_el_operador_no_puede_cambiar_la_configuracion(): void
    {
        // La página pide el permiso (sin él, marco.js vuelve al inicio con un aviso) y la
        // API rechaza el cambio.
        $this->get(route('configuracion.edit'))->assertSee('data-permiso="configuracion.gestionar"', false);

        $this->withToken(Usuario::factory()->operador()->create()->createToken('web: prueba')->plainTextToken)
            ->patchJson('/api/v1/configuracion', ['suspension_dias' => 99])
            ->assertForbidden();

        $this->assertDatabaseMissing('configuraciones', [
            'clave' => Configuracion::SUSPENSION_DIAS,
            'valor' => '99',
        ]);
    }

    /**
     * Ejemplar listo para prestar.
     *
     * Se relee después de crearlo: `estado` y `activo` los pone la base por omisión y
     * el modelo recién creado los tiene en null hasta refrescarlo, con lo cual parecería
     * no disponible y ensuciaría la prueba con un impedimento que no es el que importa.
     */
    private function ejemplarDisponible(): Ejemplar
    {
        return Ejemplar::factory()->estado(Ejemplar::ESTADO_DISPONIBLE)->create()->fresh();
    }

    /**
     * Aplica sanciones hasta alcanzar el tope y devuelve el socio ya suspendido.
     */
    private function sancionarHastaElTope(Usuario $usuario): Socio
    {
        $socio = Socio::factory()->create();

        for ($i = 1; $i <= Socio::SANCIONES_PARA_SUSPENDER; $i++) {
            $socio = $socio->fresh();
            $socio->sancionar($usuario->id_usuario, "Devolución fuera de término {$i}");
        }

        return $socio->fresh();
    }
}
