<?php

namespace App\Models;

use App\Support\DiasHabiles;
use App\Support\Permiso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Prestamo extends Model
{
    use HasFactory;

    public const ESTADO_ACTIVO = 'activo';

    public const ESTADO_DEVUELTO = 'devuelto';

    public const TIPO_NORMAL = 'normal';

    public const TIPO_SALA = 'sala';

    protected $table = 'prestamos';

    protected $primaryKey = 'id_prestamo';

    public $timestamps = false;

    protected $fillable = [
        'id_socio',
        'id_ejemplar',
        'tipo',
        'fecha_retiro',
        'fecha_vencimiento',
        'id_reserva',
    ];

    protected function casts(): array
    {
        return [
            'fecha_retiro' => 'datetime',
            'fecha_vencimiento' => 'datetime',
            'fecha_devolucion' => 'datetime',
            'fecha_creacion' => 'datetime',
            'renovado' => 'boolean',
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

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_reserva', 'id_reserva');
    }

    public function solicitudesRenovacion(): HasMany
    {
        return $this->hasMany(SolicitudRenovacion::class, 'id_prestamo', 'id_prestamo');
    }

    /**
     * La solicitud de renovación más reciente, resuelta o no. Es la que muestra la
     * aplicación al lado del préstamo: si está pendiente, o por qué la rechazaron.
     */
    public function ultimaSolicitud(): HasOne
    {
        return $this->hasOne(SolicitudRenovacion::class, 'id_prestamo', 'id_prestamo')
            ->latestOfMany('id_solicitud');
    }

    /**
     * Solicitud de renovación esperando resolución, si hay alguna.
     */
    public function solicitudPendiente(): ?SolicitudRenovacion
    {
        return $this->solicitudesRenovacion()
            ->pendientes()
            ->latest('fecha_solicitud')
            ->first();
    }

    // ====================================
    // SCOPES
    // ====================================

    /**
     * Los préstamos que puede ver el usuario: todos para el personal; para el socio, sólo
     * los suyos. El filtro lo pone el servidor, así que el socio no puede ampliarlo con un
     * parámetro del pedido.
     */
    public function scopeVisiblesPara(Builder $query, Usuario $usuario): Builder
    {
        return $usuario->tienePermiso(Permiso::PRESTAMOS_GESTIONAR)
            ? $query
            : $query->where('id_socio', $usuario->id_socio);
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ACTIVO);
    }

    /**
     * Préstamos activos cuya fecha de vencimiento ya pasó.
     */
    public function scopeVencidos(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ACTIVO)->where('fecha_vencimiento', '<', now());
    }

    /**
     * Filtros del listado (legacy: prestamos/listado.php ?filtro=activos|devueltos|vencidos|todos).
     */
    public function scopeFiltro(Builder $query, string $filtro): Builder
    {
        return match ($filtro) {
            'activos' => $query->activos(),
            'devueltos' => $query->where('estado', self::ESTADO_DEVUELTO),
            'vencidos' => $query->vencidos(),
            default => $query,
        };
    }

    // ====================================
    // REGLAS DE NEGOCIO
    // ====================================

    public function estaActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    /**
     * Activo y con la fecha de vencimiento ya superada.
     */
    public function estaVencido(): bool
    {
        return $this->estaActivo() && DiasHabiles::estaVencido($this->fecha_vencimiento);
    }

    public function diasRetraso(): int
    {
        return DiasHabiles::diasRetraso($this->fecha_vencimiento, $this->fecha_devolucion);
    }

    /**
     * Motivo por el que no se puede renovar, o null si se puede.
     * Regla: una sola renovación, y solo antes (o en el momento) del vencimiento.
     */
    public function motivoNoRenovable(): ?string
    {
        return match (true) {
            $this->renovado => 'Este préstamo ya fue renovado anteriormente.',
            ! $this->estaActivo() => 'El préstamo no está activo.',
            $this->estaVencido() => 'El préstamo está vencido, no se puede renovar.',
            default => null,
        };
    }

    public function puedeRenovarse(): bool
    {
        return $this->motivoNoRenovable() === null;
    }
}
