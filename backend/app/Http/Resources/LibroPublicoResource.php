<?php

namespace App\Http\Resources;

use App\Models\Libro;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Libro tal como lo ve cualquiera, con o sin cuenta.
 *
 * No incluye información de circulación (ejemplares concretos, próximas devoluciones):
 * eso está en CirculacionService, detrás de un endpoint protegido. Sólo informa si hay
 * algún ejemplar disponible, que es lo que necesita un visitante para decidir.
 *
 * Espera el atributo `disponible`, que agrega la consulta con withExists().
 *
 * @mixin Libro
 */
class LibroPublicoResource extends JsonResource
{
    /**
     * Criterio de novedad vigente en este pedido. Lo fija el controlador una vez, para
     * no consultar la configuración por cada libro del listado.
     */
    public static int $diasNovedad = 30;

    public function toArray(Request $request): array
    {
        return [
            'id_libro' => $this->id_libro,
            'titulo' => $this->titulo,
            'autor' => $this->autor,
            'isbn' => $this->isbn,
            'edicion' => $this->edicion,
            'editorial' => $this->editorial,
            'disciplina' => $this->disciplina,
            'fecha_alta' => $this->fecha_alta?->toIso8601String(),
            'descripcion_breve' => $this->descripcionBreve(),
            'portada_url' => $this->portada
                // El parámetro "v" cambia con cada portada nueva: invalida las copias en caché.
                ? route('api.catalogo.portada', ['libro' => $this->id_libro, 'v' => substr(md5($this->portada), 0, 8)])
                : null,
            'es_novedad' => $this->esNovedad(self::$diasNovedad),
            'destacado' => (bool) $this->destacado,
            'disponible' => (bool) $this->disponible,
        ];
    }
}
