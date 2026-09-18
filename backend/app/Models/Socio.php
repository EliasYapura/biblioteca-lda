<?php

namespace App\Models;

use App\Exceptions\ReglaNegocioException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Socio extends Model
{
    use HasFactory;

    /**
     * Carpeta del disco privado "local" (storage/app/private/dni). Las imágenes del DNI
     * no se exponen públicamente: se sirven por un controlador a usuarios autorizados.
     */
    public const CARPETA_DNI = 'dni';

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

    /**
     * Ruta de la imagen del DNI ('frente' o 'dorso') dentro del disco privado "local",
     * o null si el socio no la tiene cargada.
     */
    public function rutaImagenDni(string $lado): ?string
    {
        $archivo = $this->{"dni_{$lado}_imagen"};

        return $archivo ? self::CARPETA_DNI.'/'.$archivo : null;
    }

    // ====================================
    // REGLAS DE NEGOCIO
    // ====================================

    public function cantidadPrestamosActivos(): int
    {
        return $this->prestamos()->activos()->count();
    }

    public function tienePrestamosActivos(): bool
    {
        return $this->prestamos()->activos()->exists();
    }

    public function tienePrestamosVencidos(): bool
    {
        return $this->prestamos()->vencidos()->exists();
    }

    /**
     * Baja lógica con registro en auditoria_bajas.
     * No se permite si el socio tiene préstamos activos.
     */
    public function darDeBaja(int $idUsuario, string $motivo): void
    {
        if ($this->tienePrestamosActivos()) {
            throw ReglaNegocioException::con('No se puede dar de baja al socio porque tiene préstamos activos.');
        }

        DB::transaction(function () use ($idUsuario, $motivo) {
            $this->forceFill(['activo' => false])->save();

            AuditoriaBaja::create([
                'tabla_afectada' => 'socios',
                'id_registro' => $this->id_socio,
                'id_usuario' => $idUsuario,
                'motivo' => $motivo,
            ]);
        });
    }

    /**
     * Sanción indefinida por devolución fuera de término (automática, igual que el legacy).
     * Se registra en auditoria_sanciones para poder rastrear el historial.
     */
    public function sancionar(int $idUsuario, string $motivo): void
    {
        $this->forceFill(['sancionado' => true])->save();

        $this->registrarSancion(AuditoriaSancion::ACCION_APLICADA, $idUsuario, $motivo);
    }

    /**
     * Funcionalidad nueva de la Etapa 1: levantar manualmente la sanción.
     */
    public function quitarSancion(int $idUsuario, string $motivo): void
    {
        if (! $this->sancionado) {
            throw ReglaNegocioException::con('El socio no se encuentra sancionado.');
        }

        DB::transaction(function () use ($idUsuario, $motivo) {
            $this->forceFill(['sancionado' => false])->save();

            $this->registrarSancion(AuditoriaSancion::ACCION_LEVANTADA, $idUsuario, $motivo);
        });
    }

    private function registrarSancion(string $accion, int $idUsuario, string $motivo): void
    {
        $this->auditoriaSanciones()->create([
            'id_usuario' => $idUsuario,
            'accion' => $accion,
            'motivo' => $motivo,
        ]);
    }
}
