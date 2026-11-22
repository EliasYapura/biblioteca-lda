<?php

namespace App\Models;

use App\Support\Permiso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pedido de renovación hecho por un socio desde la aplicación móvil.
 *
 * Queda pendiente hasta que un operador o un administrador la resuelve. La renovación
 * efectiva sólo ocurre al aprobarla.
 */
class SolicitudRenovacion extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_APROBADA = 'aprobada';

    public const ESTADO_RECHAZADA = 'rechazada';

    protected $table = 'solicitudes_renovacion';

    protected $primaryKey = 'id_solicitud';

    public $timestamps = false;

    protected $fillable = ['id_prestamo', 'id_socio'];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'datetime',
            'fecha_resolucion' => 'datetime',
        ];
    }

    // ====================================
    // RELACIONES
    // ====================================

    public function prestamo(): BelongsTo
    {
        return $this->belongsTo(Prestamo::class, 'id_prestamo', 'id_prestamo');
    }

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class, 'id_socio', 'id_socio');
    }

    public function usuarioResuelve(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_resuelve', 'id_usuario');
    }

    // ====================================
    // CONSULTAS
    // ====================================

    /**
     * Los solicitudes que puede ver el usuario: todos para el personal; para el socio, sólo
     * los suyos. El filtro lo pone el servidor, así que el socio no puede ampliarlo con un
     * parámetro del pedido.
     */
    public function scopeVisiblesPara(Builder $query, Usuario $usuario): Builder
    {
        return $usuario->tienePermiso(Permiso::SOLICITUDES_RESOLVER)
            ? $query
            : $query->where('id_socio', $usuario->id_socio);
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_PENDIENTE);
    }

    public function scopeResueltas(Builder $query): Builder
    {
        return $query->whereIn('estado', [self::ESTADO_APROBADA, self::ESTADO_RECHAZADA]);
    }

    // ====================================
    // ESTADO
    // ====================================

    public function estaPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_APROBADA => 'Aprobada',
            self::ESTADO_RECHAZADA => 'Rechazada',
            default => 'Pendiente',
        };
    }

    public function claseEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_APROBADA => 'bg-success',
            self::ESTADO_RECHAZADA => 'bg-danger',
            default => 'bg-warning text-dark',
        };
    }
}
