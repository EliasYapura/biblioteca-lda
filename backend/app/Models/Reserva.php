<?php

namespace App\Models;

use App\Support\Permiso;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reserva extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_EJECUTADA = 'ejecutada';

    public const ESTADO_CANCELADA = 'cancelada';

    protected $table = 'reservas';

    protected $primaryKey = 'id_reserva';

    public $timestamps = false;

    protected $fillable = [
        'id_socio',
        'id_ejemplar',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_retiro' => 'datetime',
            'fecha_cancelacion' => 'datetime',
            'fecha_creacion' => 'datetime',
        ];
    }

    // ====================================
    // RELACIONES
    // ====================================

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class, 'id_socio', 'id_socio');
    }

    public function ejemplar(): BelongsTo
    {
        return $this->belongsTo(Ejemplar::class, 'id_ejemplar', 'id_ejemplar');
    }

    public function prestamo(): HasOne
    {
        return $this->hasOne(Prestamo::class, 'id_reserva', 'id_reserva');
    }

    // ====================================
    // SCOPES
    // ====================================

    /**
     * Los reservas que puede ver el usuario: todos para el personal; para el socio, sólo
     * los suyos. El filtro lo pone el servidor, así que el socio no puede ampliarlo con un
     * parámetro del pedido.
     */
    public function scopeVisiblesPara(Builder $query, Usuario $usuario): Builder
    {
        return $usuario->tienePermiso(Permiso::RESERVAS_GESTIONAR)
            ? $query
            : $query->where('id_socio', $usuario->id_socio);
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_PENDIENTE);
    }

    /**
     * Pendientes cuya fecha de inicio (retiro) ya pasó sin que se retiraran.
     */
    public function scopeVencidas(Builder $query): Builder
    {
        return $query->pendientes()->whereDate('fecha_inicio', '<', today());
    }

    /**
     * Reservas pendientes cuyo rango [fecha_inicio, fecha_fin] se superpone con el indicado.
     */
    public function scopeSolapadas(Builder $query, CarbonInterface $inicio, CarbonInterface $fin): Builder
    {
        return $query->pendientes()
            ->whereDate('fecha_inicio', '<=', $fin)
            ->whereDate('fecha_fin', '>=', $inicio);
    }

    /**
     * Filtros del listado (legacy: reservas/listado.php ?filtro=pendientes|ejecutadas|canceladas|vencidas|todos).
     */
    public function scopeFiltro(Builder $query, string $filtro): Builder
    {
        return match ($filtro) {
            'pendientes' => $query->pendientes(),
            'ejecutadas' => $query->where('estado', self::ESTADO_EJECUTADA),
            'canceladas' => $query->where('estado', self::ESTADO_CANCELADA),
            'vencidas' => $query->vencidas(),
            default => $query,
        };
    }

    // ====================================
    // REGLAS DE NEGOCIO
    // ====================================

    public function estaPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function estaVencida(): bool
    {
        return $this->estaPendiente() && $this->fecha_inicio->lt(today());
    }

    public function getBadgeEstadoAttribute(): string
    {
        return match (true) {
            $this->estaVencida() => 'bg-danger',
            $this->estado === self::ESTADO_PENDIENTE => 'bg-warning text-dark',
            $this->estado === self::ESTADO_EJECUTADA => 'bg-success',
            default => 'bg-secondary',
        };
    }
}
