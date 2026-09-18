<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    // ====================================
    // SCOPES
    // ====================================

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
}
