<?php

namespace App\Models;

use App\Exceptions\ReglaNegocioException;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Socio extends Model
{
    use HasFactory;

    /**
     * Carpeta del disco privado "local" (storage/app/private/dni). Las imágenes del DNI
     * no se exponen públicamente: se sirven por un controlador a usuarios autorizados.
     */
    public const CARPETA_DNI = 'dni';

    /** Lados del DNI que se guardan escaneados. */
    public const LADOS_DNI = ['frente', 'dorso'];

    /**
     * Sanciones vigentes que hacen falta para suspender la cuenta.
     */
    public const SANCIONES_PARA_SUSPENDER = 3;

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
            'sanciones_acumuladas' => 'integer',
            'suspendido_hasta' => 'datetime',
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

    public function solicitudesRenovacion(): HasMany
    {
        return $this->hasMany(SolicitudRenovacion::class, 'id_socio', 'id_socio');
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

    /**
     * Guarda la imagen de un lado del DNI en el disco privado y, si había otra, la borra.
     * No guarda el modelo: lo hace quien la llama, junto con el resto de los datos.
     *
     * El nombre del archivo sigue el formato del legacy: {dni}_dni_{lado}_{timestamp}.jpg
     */
    public function asignarImagenDni(string $lado, UploadedFile $archivo): void
    {
        $anterior = $this->rutaImagenDni($lado);
        $nombre = "{$this->dni}_dni_{$lado}_".now()->timestamp.'.'.strtolower($archivo->getClientOriginalExtension());

        $archivo->storeAs(self::CARPETA_DNI, $nombre, 'local');
        $this->{"dni_{$lado}_imagen"} = $nombre;

        if ($anterior !== null && $anterior !== $this->rutaImagenDni($lado)) {
            Storage::disk('local')->delete($anterior);
        }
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
        // Una segunda baja duplicaría el registro de auditoría.
        if (! $this->activo) {
            throw ReglaNegocioException::con('El socio ya está dado de baja.');
        }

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
    /**
     * Aplica una sanción y la suma a las acumuladas.
     *
     * Al llegar a SANCIONES_PARA_SUSPENDER, la cuenta queda suspendida por la cantidad
     * de días que define la administración. La suspensión no se levanta a mano: termina
     * sola al cumplirse el plazo, y entonces el contador vuelve a cero.
     */
    public function sancionar(int $idUsuario, string $motivo): void
    {
        DB::transaction(function () use ($idUsuario, $motivo) {
            // Si venía de una suspensión ya cumplida, se salda antes de contar la nueva.
            $this->regularizarSuspension($idUsuario);

            $acumuladas = $this->sanciones_acumuladas + 1;

            $this->forceFill([
                'sancionado' => true,
                'sanciones_acumuladas' => $acumuladas,
            ])->save();

            $this->registrarSancion(AuditoriaSancion::ACCION_APLICADA, $idUsuario, $motivo);

            if ($acumuladas >= self::SANCIONES_PARA_SUSPENDER) {
                $this->suspender($idUsuario);
            }
        });
    }

    /**
     * Suspende la cuenta por el plazo configurado.
     */
    private function suspender(int $idUsuario): void
    {
        $dias = Configuracion::diasDeSuspension();
        $hasta = now()->addDays($dias)->endOfDay();

        $this->forceFill(['suspendido_hasta' => $hasta])->save();

        $this->registrarSancion(
            AuditoriaSancion::ACCION_SUSPENSION_APLICADA,
            $idUsuario,
            "Acumuló {$this->sanciones_acumuladas} sanciones. Cuenta suspendida por "
                ."{$dias} día(s), hasta el ".$hasta->format('d/m/Y').'.',
        );
    }

    /**
     * Si la suspensión ya se cumplió, la salda: libera la cuenta y pone el contador
     * de sanciones en cero.
     *
     * Se llama desde las operaciones que necesitan el estado al día. Las consultas de
     * sólo lectura usan [suspensionVigente] y [sancionesVigentes], que no escriben.
     */
    public function regularizarSuspension(?int $idUsuario = null): void
    {
        if ($this->suspendido_hasta === null || $this->suspensionVigente()) {
            return;
        }

        $cumplidaEl = $this->suspendido_hasta;

        $this->forceFill([
            'suspendido_hasta' => null,
            'sanciones_acumuladas' => 0,
            'sancionado' => false,
        ])->save();

        if ($idUsuario !== null) {
            $this->registrarSancion(
                AuditoriaSancion::ACCION_SUSPENSION_CUMPLIDA,
                $idUsuario,
                'Cumplió la suspensión vencida el '.$cumplidaEl->format('d/m/Y')
                    .'. El contador de sanciones vuelve a cero.',
            );
        }
    }

    /**
     * `true` si la cuenta está suspendida en este momento.
     */
    public function suspensionVigente(?CarbonInterface $momento = null): bool
    {
        return $this->suspendido_hasta !== null
            && $this->suspendido_hasta->greaterThan($momento ?? now());
    }

    /**
     * Sanciones que cuentan hoy. Cero si la suspensión ya se cumplió, aunque el
     * contador guardado todavía no se haya saldado.
     */
    public function sancionesVigentes(): int
    {
        if ($this->suspensionCumplida()) {
            return 0;
        }

        return $this->sanciones_acumuladas;
    }

    /**
     * `true` si tuvo una suspensión que ya terminó pero todavía no se saldó en la base.
     */
    public function suspensionCumplida(): bool
    {
        return $this->suspendido_hasta !== null && ! $this->suspensionVigente();
    }

    /**
     * Días que faltan para que termine la suspensión. 0 si no está suspendido.
     */
    public function diasDeSuspensionRestantes(): int
    {
        if (! $this->suspensionVigente()) {
            return 0;
        }

        return (int) ceil(now()->diffInDays($this->suspendido_hasta, absolute: true));
    }

    /**
     * Funcionalidad nueva de la Etapa 1: levantar manualmente la sanción.
     *
     * Levantar una sanción significa que no correspondía, así que también la descuenta
     * de las acumuladas. Si con eso el socio baja del tope, la suspensión que se había
     * disparado deja de tener efecto: es la salida para una sanción aplicada por error.
     */
    public function quitarSancion(int $idUsuario, string $motivo): void
    {
        if (! $this->sancionado && ! $this->suspensionVigente()) {
            throw ReglaNegocioException::con('El socio no se encuentra sancionado.');
        }

        DB::transaction(function () use ($idUsuario, $motivo) {
            $acumuladas = max(0, $this->sanciones_acumuladas - 1);
            $levantaSuspension = $this->suspensionVigente()
                && $acumuladas < self::SANCIONES_PARA_SUSPENDER;

            $this->forceFill([
                'sancionado' => false,
                'sanciones_acumuladas' => $acumuladas,
                'suspendido_hasta' => $levantaSuspension ? null : $this->suspendido_hasta,
            ])->save();

            $this->registrarSancion(AuditoriaSancion::ACCION_LEVANTADA, $idUsuario, $motivo);

            if ($levantaSuspension) {
                $this->registrarSancion(
                    AuditoriaSancion::ACCION_SUSPENSION_CUMPLIDA,
                    $idUsuario,
                    'Se levantó la suspensión: al quitar la sanción el socio quedó por '
                        .'debajo de las '.self::SANCIONES_PARA_SUSPENDER.' acumuladas.',
                );
            }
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
