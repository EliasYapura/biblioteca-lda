<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Libro extends Model
{
    use HasFactory;

    protected $table = 'libros';

    protected $primaryKey = 'id_libro';

    public $timestamps = false;

    protected $fillable = [
        'titulo',
        'isbn',
        'autor',
        'edicion',
        'editorial',
        'disciplina',
        'cantidad_ejemplares',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_ejemplares' => 'integer',
            'activo' => 'boolean',
            'fecha_alta' => 'datetime',
        ];
    }

    // ====================================
    // RELACIONES
    // ====================================

    public function ejemplares(): HasMany
    {
        return $this->hasMany(Ejemplar::class, 'id_libro', 'id_libro');
    }

    // ====================================
    // SCOPES
    // ====================================

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Búsqueda por ISBN, título o autor (equivalente a Libro::listar del legacy).
     */
    public function scopeBuscar(Builder $query, ?string $filtro): Builder
    {
        return $query->when($filtro, function (Builder $q, string $filtro) {
            $q->where(function (Builder $q) use ($filtro) {
                $q->where('isbn', 'like', "%{$filtro}%")
                    ->orWhere('titulo', 'like', "%{$filtro}%")
                    ->orWhere('autor', 'like', "%{$filtro}%");
            });
        });
    }
}
