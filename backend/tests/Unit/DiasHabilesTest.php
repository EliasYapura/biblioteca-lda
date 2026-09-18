<?php

namespace Tests\Unit;

use App\Support\DiasHabiles;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DiasHabilesTest extends TestCase
{
    /**
     * Retiro → vencimiento esperado (7 días hábiles, sin contar el día del retiro, a las 18:00).
     */
    public static function casosVencimiento(): array
    {
        return [
            'retiro lunes' => ['2026-09-14 10:00', '2026-09-23 18:00'],     // lun → mié de la semana siguiente
            'retiro miércoles' => ['2026-09-16 09:30', '2026-09-25 18:00'], // mié → vie siguiente
            'retiro viernes' => ['2026-09-18 17:00', '2026-09-29 18:00'],   // vie → mar (saltea 2 fines de semana)
            'retiro sábado' => ['2026-09-19 11:00', '2026-09-29 18:00'],    // sáb → mar (empieza a contar el lunes)
            'retiro domingo' => ['2026-09-20 11:00', '2026-09-29 18:00'],   // dom → mar
        ];
    }

    #[DataProvider('casosVencimiento')]
    public function test_suma_siete_dias_habiles_y_vence_a_las_18(string $retiro, string $vencimientoEsperado): void
    {
        $vencimiento = DiasHabiles::calcularFechaVencimiento(Carbon::parse($retiro));

        $this->assertSame($vencimientoEsperado, $vencimiento->format('Y-m-d H:i'));
    }

    public function test_no_son_siete_dias_corridos(): void
    {
        $retiro = Carbon::parse('2026-09-14 10:00'); // lunes

        $vencimiento = DiasHabiles::calcularFechaVencimiento($retiro);

        $this->assertNotSame($retiro->copy()->addDays(7)->toDateString(), $vencimiento->toDateString());
        $this->assertTrue($vencimiento->isWeekday());
    }

    public function test_no_modifica_la_fecha_de_retiro(): void
    {
        $retiro = Carbon::parse('2026-09-14 10:00');

        DiasHabiles::calcularFechaVencimiento($retiro);

        $this->assertSame('2026-09-14 10:00', $retiro->format('Y-m-d H:i'));
    }

    public function test_vencido_solo_despues_de_las_18(): void
    {
        $vencimiento = Carbon::parse('2026-09-23 18:00');

        $this->assertFalse(DiasHabiles::estaVencido($vencimiento, Carbon::parse('2026-09-23 17:59')));
        $this->assertFalse(DiasHabiles::estaVencido($vencimiento, Carbon::parse('2026-09-23 18:00')));
        $this->assertTrue(DiasHabiles::estaVencido($vencimiento, Carbon::parse('2026-09-23 18:01')));
    }

    public function test_dias_de_retraso_se_cuentan_en_dias_naturales(): void
    {
        $vencimiento = Carbon::parse('2026-09-23 18:00');

        $this->assertSame(0, DiasHabiles::diasRetraso($vencimiento, Carbon::parse('2026-09-23 12:00')));
        $this->assertSame(0, DiasHabiles::diasRetraso($vencimiento, Carbon::parse('2026-09-23 20:00')));
        $this->assertSame(1, DiasHabiles::diasRetraso($vencimiento, Carbon::parse('2026-09-24 08:00')));
        $this->assertSame(5, DiasHabiles::diasRetraso($vencimiento, Carbon::parse('2026-09-28 10:00')));
    }

    public function test_formato_en_espanol(): void
    {
        $this->assertSame('Miércoles 23/09/2026 18:00', DiasHabiles::formatear(Carbon::parse('2026-09-23 18:00')));
    }
}
