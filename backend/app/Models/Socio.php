<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Socio extends Model
{
    use HasFactory;

    protected $table = 'socios';

    protected $primaryKey = 'id_socio';

    public $timestamps = false;

    protected $fillable = [
        'apellido',
        'nombres',
        'dni',
        'domicilio',
        'localidad',
        'provincia',
        'telefono',
        'correo',
        'tipo',
        'carreras_o_materias',
        'dni_frente_imagen',
        'dni_dorso_imagen',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'sancionado' => 'boolean',
            'fecha_alta' => 'datetime',
        ];
    }

    // ====================================
    // RELACIONES
    // ====================================

    public function prestamos(): HasMany
    {
        return $this->hasMany(Prestamo::class, 'id_socio', 'id_socio');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_socio', 'id_socio');
    }

    public function usuario(): HasOne
    {
        return $this->hasOne(Usuario::class, 'id_socio', 'id_socio');
    }

    public function auditoriaSanciones(): HasMany
    {
        return $this->hasMany(AuditoriaSancion::class, 'id_socio', 'id_socio');
    }

    // ====================================
    // SCOPES
    // ====================================

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Búsqueda por DNI, apellido o nombres (equivalente a Socio::listar del legacy).
     */
    public function scopeBuscar(Builder $query, ?string $filtro): Builder
    {
        return $query->when($filtro, function (Builder $q, string $filtro) {
            $q->where(function (Builder $q) use ($filtro) {
                $q->where('dni', 'like', "%{$filtro}%")
                    ->orWhere('apellido', 'like', "%{$filtro}%")
                    ->orWhere('nombres', 'like', "%{$filtro}%");
            });
        });
    }

    // ====================================
    // ACCESORES
    // ====================================

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellido}, {$this->nombres}";
    }
}
