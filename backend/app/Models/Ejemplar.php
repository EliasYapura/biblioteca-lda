<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ejemplar extends Model
{
    use HasFactory;

    public const ESTADO_DISPONIBLE = 'disponible';
    public const ESTADO_PRESTADO = 'prestado';
    public const ESTADO_RESERVADO = 'reservado';
    public const ESTADO_EN_SALA = 'en_sala';
    public const ESTADO_BAJA = 'baja';

    protected $table = 'ejemplares';

    protected $primaryKey = 'id_ejemplar';

    public $timestamps = false;

    protected $fillable = [
        'id_libro',
        'codigo_ejemplar',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'fecha_alta' => 'datetime',
        ];
    }

    // ====================================
    // RELACIONES
    // ====================================

    public function libro(): BelongsTo
    {
        return $this->belongsTo(Libro::class, 'id_libro', 'id_libro');
    }

    public function prestamos(): HasMany
    {
        return $this->hasMany(Prestamo::class, 'id_ejemplar', 'id_ejemplar');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_ejemplar', 'id_ejemplar');
    }

    // ====================================
    // SCOPES
    // ====================================

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('activo', true)->where('estado', self::ESTADO_DISPONIBLE);
    }
}
