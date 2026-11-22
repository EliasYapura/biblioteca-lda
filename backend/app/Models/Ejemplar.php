<?php

namespace App\Models;

use App\Exceptions\ReglaNegocioException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    // ====================================
    // REGLAS DE NEGOCIO
    // ====================================

    public function estaPrestado(): bool
    {
        return $this->prestamos()->activos()->exists();
    }

    public function estaReservado(): bool
    {
        return $this->reservas()->pendientes()->exists();
    }

    /**
     * Clase de badge Bootstrap según el estado (mismos colores que el legacy).
     */
    public function getBadgeEstadoAttribute(): string
    {
        return match ($this->estado) {
            self::ESTADO_DISPONIBLE => 'bg-success',
            self::ESTADO_PRESTADO => 'bg-warning text-dark',
            self::ESTADO_RESERVADO => 'bg-info',
            self::ESTADO_EN_SALA => 'bg-secondary',
            default => 'bg-danger',
        };
    }

    /**
     * Baja lógica (activo = 0, estado = baja) con auditoría y actualización del stock del libro.
     */
    public function darDeBaja(int $idUsuario, string $motivo): void
    {
        // Una segunda baja duplicaría el registro de auditoría.
        if (! $this->activo) {
            throw ReglaNegocioException::con('El ejemplar ya está dado de baja.');
        }

        if ($this->estaPrestado() || $this->estaReservado()) {
            throw ReglaNegocioException::con('No se puede dar de baja el ejemplar porque está prestado o reservado.');
        }

        DB::transaction(function () use ($idUsuario, $motivo) {
            $this->forceFill(['activo' => false, 'estado' => self::ESTADO_BAJA])->save();

            AuditoriaBaja::create([
                'tabla_afectada' => 'ejemplares',
                'id_registro' => $this->id_ejemplar,
                'id_usuario' => $idUsuario,
                'motivo' => $motivo,
            ]);

            $this->libro->sincronizarCantidad();
        });
    }
}
