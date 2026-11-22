<?php

namespace App\Models;

use App\Exceptions\ReglaNegocioException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Libro extends Model
{
    use HasFactory;

    public const DISCIPLINAS = [
        'Informática', 'Matemática', 'Física', 'Química', 'Ingeniería', 'Administración', 'Economía',
        'Derecho', 'Ciencias Sociales', 'Literatura', 'Historia', 'Filosofía', 'Biología', 'Medicina',
        'Arquitectura', 'Arte', 'Educación', 'Psicología', 'Otro',
    ];

    /**
     * Carpeta del disco privado donde se guardan las portadas.
     */
    public const CARPETA_PORTADAS = 'portadas';

    /**
     * Largo de la descripción recortada que muestra el listado del catálogo.
     */
    public const LARGO_DESCRIPCION_BREVE = 160;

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
        'descripcion',
        'destacado',
        'cantidad_ejemplares',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_ejemplares' => 'integer',
            'activo' => 'boolean',
            'destacado' => 'boolean',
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

    /**
     * Agrega la cantidad de ejemplares disponibles (evita una consulta por fila en los listados).
     */
    public function scopeConDisponibles(Builder $query): Builder
    {
        return $query->withCount(['ejemplares as disponibles_count' => fn (Builder $q) => $q->disponibles()]);
    }

    /**
     * Libros con al menos un ejemplar disponible.
     */
    public function scopeConEjemplaresDisponibles(Builder $query): Builder
    {
        return $query->whereHas('ejemplares', fn (Builder $q) => $q->disponibles());
    }

    /**
     * Novedades: dados de alta dentro de los últimos `$dias` días (criterio en Configuracion).
     */
    public function scopeNovedades(Builder $query, int $dias): Builder
    {
        return $query->where('fecha_alta', '>=', now()->subDays($dias));
    }

    public function scopeDestacados(Builder $query): Builder
    {
        return $query->where('destacado', true);
    }

    // ====================================
    // CATÁLOGO
    // ====================================

    public function esNovedad(int $dias): bool
    {
        return $this->fecha_alta !== null && $this->fecha_alta->greaterThanOrEqualTo(now()->subDays($dias));
    }

    /**
     * Descripción recortada para el listado, sin cortar palabras.
     */
    public function descripcionBreve(): ?string
    {
        if ($this->descripcion === null || trim($this->descripcion) === '') {
            return null;
        }

        return Str::limit(Str::squish($this->descripcion), self::LARGO_DESCRIPCION_BREVE, '…', preserveWords: true);
    }

    public function rutaPortada(): ?string
    {
        return $this->portada ? self::CARPETA_PORTADAS.'/'.$this->portada : null;
    }

    public function tienePortada(): bool
    {
        $ruta = $this->rutaPortada();

        return $ruta !== null && Storage::disk('local')->exists($ruta);
    }

    /**
     * Reemplaza la portada y borra el archivo anterior.
     *
     * El nombre lleva un sufijo aleatorio: cambia con cada portada nueva, así la
     * dirección de la imagen cambia también y ningún cliente sigue mostrando la vieja.
     */
    public function guardarPortada(UploadedFile $archivo): void
    {
        $anterior = $this->rutaPortada();

        $nombre = $this->id_libro.'_'.Str::lower(Str::random(12)).'.'.$archivo->extension();
        $archivo->storeAs(self::CARPETA_PORTADAS, $nombre, 'local');

        $this->forceFill(['portada' => $nombre])->save();

        if ($anterior !== null) {
            Storage::disk('local')->delete($anterior);
        }
    }

    public function quitarPortada(): void
    {
        if ($ruta = $this->rutaPortada()) {
            Storage::disk('local')->delete($ruta);
        }

        $this->forceFill(['portada' => null])->save();
    }

    // ====================================
    // REGLAS DE NEGOCIO
    // ====================================

    /**
     * Alta de libro (legacy: libros/procesar.php, acción "crear").
     *
     * Si el ISBN ya existe no se duplica el libro: se incrementa su stock creando
     * nuevos ejemplares con código ISBN-uniqid. Si es nuevo, se crea con los
     * ejemplares ISBN-001, ISBN-002, etc.
     *
     * @return array{0: Libro, 1: bool} El libro y si fue creado (true) o incrementado (false).
     */
    public static function registrarIngreso(array $datos, int $cantidad): array
    {
        return DB::transaction(function () use ($datos, $cantidad) {
            $existente = self::where('isbn', $datos['isbn'])->lockForUpdate()->first();

            if ($existente) {
                for ($i = 0; $i < $cantidad; $i++) {
                    $existente->ejemplares()->create([
                        'codigo_ejemplar' => $existente->isbn.'-'.uniqid(),
                        'observacion' => 'Ingreso automático por incremento de stock',
                    ]);
                }
                $existente->sincronizarCantidad();

                return [$existente, false];
            }

            $libro = self::create($datos + ['cantidad_ejemplares' => $cantidad]);

            for ($i = 1; $i <= $cantidad; $i++) {
                $libro->ejemplares()->create([
                    'codigo_ejemplar' => $libro->isbn.'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    'observacion' => 'Nuevo ingreso',
                ]);
            }

            return [$libro, true];
        });
    }

    /**
     * Agrega un ejemplar con su código y observación, y actualiza la cantidad del libro.
     *
     * @param  array{codigo_ejemplar: string, observacion: string}  $datos
     */
    public function agregarEjemplar(array $datos): Ejemplar
    {
        return DB::transaction(function () use ($datos) {
            $ejemplar = $this->ejemplares()->create($datos);
            $this->sincronizarCantidad();

            return $ejemplar;
        });
    }

    /**
     * cantidad_ejemplares = ejemplares activos (legacy: Ejemplar::actualizarCantidadEnLibro).
     */
    public function sincronizarCantidad(): void
    {
        $this->forceFill(['cantidad_ejemplares' => $this->ejemplares()->activos()->count()])->save();
    }

    /**
     * Ejemplares en préstamo (domiciliario o en sala) o reservados.
     */
    public function tieneEjemplaresPrestadosOReservados(): bool
    {
        return $this->ejemplares()
            ->whereIn('estado', [Ejemplar::ESTADO_PRESTADO, Ejemplar::ESTADO_EN_SALA, Ejemplar::ESTADO_RESERVADO])
            ->exists();
    }

    /**
     * Cantidad de ejemplares activos por estado, p. ej. ['disponible' => 3, 'prestado' => 1].
     *
     * @return array<string, int>
     */
    public function estadisticasEjemplares(): array
    {
        return $this->ejemplares()->activos()
            ->selectRaw('estado, COUNT(*) as cantidad')
            ->groupBy('estado')
            ->pluck('cantidad', 'estado')
            ->map(fn ($cantidad) => (int) $cantidad)
            ->all();
    }

    public function darDeBaja(int $idUsuario, string $motivo): void
    {
        // Una segunda baja duplicaría el registro de auditoría.
        if (! $this->activo) {
            throw ReglaNegocioException::con('El libro ya está dado de baja.');
        }

        if ($this->tieneEjemplaresPrestadosOReservados()) {
            throw ReglaNegocioException::con('No se puede dar de baja el libro porque tiene ejemplares prestados o reservados.');
        }

        DB::transaction(function () use ($idUsuario, $motivo) {
            $this->forceFill(['activo' => false])->save();

            AuditoriaBaja::create([
                'tabla_afectada' => 'libros',
                'id_registro' => $this->id_libro,
                'id_usuario' => $idUsuario,
                'motivo' => $motivo,
            ]);
        });
    }
}
