<?php

namespace App\Http\Resources;

use App\Models\Socio;
use App\Support\EstadoCuentaSocio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ficha del socio con el estado de su cuenta (docs/api-contrato.md, sección 12).
 *
 * La reciben el propio socio y el personal. Nunca incluye las imágenes del DNI, que son
 * el dato más sensible de la ficha: sólo indica si están cargadas, y el personal las pide
 * aparte, con su token.
 *
 * @mixin Socio
 */
class SocioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_socio' => $this->id_socio,
            'apellido' => $this->apellido,
            'nombres' => $this->nombres,
            'dni' => $this->dni,
            'domicilio' => $this->domicilio,
            'localidad' => $this->localidad,
            'provincia' => $this->provincia,
            'telefono' => $this->telefono,
            'correo' => $this->correo,
            'tipo' => $this->tipo,
            'carreras_o_materias' => $this->carreras_o_materias,
            'fecha_alta' => $this->fecha_alta?->toIso8601String(),
            'activo' => (bool) $this->activo,
            // Sólo en el listado del personal (GET /socios): lo muestra la búsqueda de los
            // formularios de préstamo y reserva.
            'prestamos_activos' => $this->when(
                array_key_exists('prestamos_activos', $this->resource->getAttributes()),
                fn () => (int) $this->prestamos_activos,
            ),
            'dni_cargado' => [
                'frente' => $this->dni_frente_imagen !== null,
                'dorso' => $this->dni_dorso_imagen !== null,
            ],
            'estado_cuenta' => [
                // Cumplida la suspensión, la sanción ya no rige aunque el registro todavía
                // no se haya saldado.
                'sancionado' => (bool) $this->sancionado && ! $this->suspensionCumplida(),
                // Lo guardado y lo que cuenta hoy: difieren si una suspensión ya se cumplió
                // y todavía no se saldó (ver Socio::regularizarSuspension).
                'sanciones_acumuladas' => (int) $this->sanciones_acumuladas,
                'sanciones_vigentes' => $this->sancionesVigentes(),
                'sanciones_para_suspender' => Socio::SANCIONES_PARA_SUSPENDER,
                'suspendido_hasta' => $this->suspensionVigente()
                    ? $this->suspendido_hasta->toIso8601String()
                    : null,
                'dias_de_suspension_restantes' => $this->diasDeSuspensionRestantes(),
                // El mismo aviso que muestran la aplicación y el portal. En el listado se
                // omite: costaría una consulta de préstamos vencidos por cada socio.
                'resumen' => $this->unless($request->routeIs('api.socios.index'), fn () => $this->resumen()),
            ],
            // Sólo en la ficha que pide el personal: quién aplicó o levantó cada sanción.
            'historial_sanciones' => $this->whenLoaded('auditoriaSanciones', fn () => $this->auditoriaSanciones
                ->map(fn ($registro) => [
                    'fecha' => $registro->fecha_hora?->toIso8601String(),
                    'accion' => $registro->accion,
                    'motivo' => $registro->motivo,
                    'usuario' => $registro->usuario?->nombre_usuario,
                ])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resumen(): array
    {
        $estado = EstadoCuentaSocio::de($this->resource);

        return [
            'nivel' => $estado->nivel,
            // Ícono de Bootstrap Icons, sin el prefijo "bi-": lo usa el portal web.
            'icono' => $estado->icono,
            'titulo' => $estado->titulo,
            'detalle' => $estado->detalle,
            'puede_operar' => $estado->puedeOperar,
        ];
    }
}
