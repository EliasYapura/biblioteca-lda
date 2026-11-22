<?php

namespace App\Support;

use App\Models\Socio;

/**
 * Estado de la cuenta del socio tal como se le muestra: si puede operar y, si no, por qué.
 *
 * Es el mismo criterio que usa la aplicación móvil en su perfil, para que el portal web y
 * la aplicación digan lo mismo sobre la misma cuenta. El orden importa: una suspensión
 * pesa más que una sanción, y una sanción más que un préstamo vencido.
 *
 * Sólo describe: las reglas que impiden operar las aplica el servidor en cada operación
 * (ReservaService, PrestamoService, SolicitudRenovacionService).
 */
final class EstadoCuentaSocio
{
    private function __construct(
        /** Color de Bootstrap del aviso: danger, warning o success. */
        public readonly string $nivel,
        /** Ícono de Bootstrap Icons, sin el prefijo `bi-`. */
        public readonly string $icono,
        public readonly string $titulo,
        public readonly string $detalle,
        public readonly bool $puedeOperar,
    ) {}

    public static function de(Socio $socio): self
    {
        $maximo = Socio::SANCIONES_PARA_SUSPENDER;
        $vencidos = $socio->prestamos()->vencidos()->count();

        if ($socio->suspensionVigente()) {
            $dias = $socio->diasDeSuspensionRestantes();

            return new self(
                'danger',
                'slash-circle',
                'Cuenta suspendida',
                "Se acumularon {$maximo} sanciones. Hasta el {$socio->suspendido_hasta->format('d/m/Y')} "
                    ."no es posible pedir, reservar ni renovar. Faltan {$dias} día(s).",
                false,
            );
        }

        // Cumplida la suspensión, la sanción ya no rige aunque el registro todavía no se
        // haya saldado (Socio::regularizarSuspension).
        if ($socio->sancionado && ! $socio->suspensionCumplida()) {
            $avisoVencidos = $vencidos === 0
                ? ''
                : ' Además, hay '.self::prestamosVencidos($vencidos).' sin devolver.';

            return new self(
                'warning',
                'exclamation-triangle-fill',
                "{$socio->sancionesVigentes()} de {$maximo} sanciones",
                "No es posible pedir, reservar ni renovar libros. Al llegar a {$maximo} la cuenta "
                    .'queda suspendida por un tiempo.'.$avisoVencidos,
                false,
            );
        }

        if ($vencidos > 0) {
            $lo = $vencidos === 1 ? 'lo' : 'los';
            $esta = $vencidos === 1 ? 'está' : 'están';

            return new self(
                'danger',
                'clock-history',
                ucfirst(self::prestamosVencidos($vencidos)),
                "Hasta devolver{$lo} no es posible pedir, reservar ni renovar. Ya {$esta} fuera de "
                    ."término: al devolver{$lo} se registra una sanción.",
                false,
            );
        }

        return new self(
            'success',
            'check-circle-fill',
            'Sin sanciones',
            'Es posible pedir prestados y reservar libros con normalidad.',
            true,
        );
    }

    private static function prestamosVencidos(int $cantidad): string
    {
        return $cantidad === 1 ? '1 préstamo vencido' : "{$cantidad} préstamos vencidos";
    }
}
