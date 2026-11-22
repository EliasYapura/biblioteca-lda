<?php

namespace App\Models;

use App\Exceptions\ReglaNegocioException;
use App\Support\Permiso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Usuario del sistema. Reemplaza al modelo "User" por defecto de Laravel
 * para conservar la tabla "usuarios" del esquema original.
 *
 * La aplicación móvil y la interfaz web se autentican con tokens de Sanctum (ver
 * routes/api.php y docs/api-contrato.md).
 */
class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory;

    public const ROL_ADMINISTRADOR = 'administrador';

    public const ROL_OPERADOR = 'operador';

    public const ROL_SOCIO = 'socio';

    public const ROLES = [self::ROL_ADMINISTRADOR, self::ROL_OPERADOR, self::ROL_SOCIO];

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    protected $fillable = [
        'nombre_usuario',
        'password_hash',
        'rol',
        'id_socio',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        // Sin cast "hashed": rechaza los hashes del legacy (bcrypt con otro costo).
        // El hash se genera explícitamente con Hash::make() al crear o cambiar la contraseña.
        return [
            'activo' => 'boolean',
            'fecha_creacion' => 'datetime',
        ];
    }

    // ====================================
    // AUTENTICACIÓN
    // ====================================

    /**
     * La contraseña se guarda en la columna "password_hash" del esquema original.
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /**
     * La tabla original no tiene columna remember_token: se deshabilita "recordarme".
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * Revoca todos los tokens del usuario: cierra la sesión en la aplicación y en el
     * navegador. Se usa al cambiar la contraseña desde la administración, al dar de baja
     * la cuenta y al cambiarle el rol o el socio vinculado.
     */
    public function cerrarSesiones(): void
    {
        $this->tokens()->delete();
    }

    /**
     * Revoca todos los tokens del usuario salvo `$conservar`, el del acceso que hizo el
     * pedido. Sin token (el portal web con sesión), los revoca todos.
     */
    public function cerrarOtrasSesiones(?PersonalAccessToken $conservar): void
    {
        $this->tokens()
            ->when($conservar, fn ($q, PersonalAccessToken $token) => $q->whereKeyNot($token->getKey()))
            ->delete();
    }

    /**
     * Guarda la contraseña nueva y cierra las sesiones abiertas con la anterior, salvo
     * la que se indique.
     */
    public function cambiarPassword(string $password, ?PersonalAccessToken $conservar = null): void
    {
        $this->forceFill(['password_hash' => Hash::make($password)])->save();
        $this->cerrarOtrasSesiones($conservar);
    }

    // ====================================
    // GESTIÓN (sólo Administrador)
    // ====================================

    /**
     * Crea un usuario. El socio vinculado sólo se guarda si el rol es socio.
     *
     * @param  array{nombre_usuario: string, password: string, rol: string, id_socio?: int|null}  $datos
     */
    public static function registrar(array $datos): self
    {
        return self::create([
            'nombre_usuario' => $datos['nombre_usuario'],
            'password_hash' => Hash::make($datos['password']),
            'rol' => $datos['rol'],
            'id_socio' => $datos['rol'] === self::ROL_SOCIO ? $datos['id_socio'] : null,
        ]);
    }

    /**
     * Modifica el nombre, el rol o el socio vinculado. Los campos que no llegan quedan
     * como están; el socio vinculado sólo se conserva si el rol es socio.
     *
     * Si cambia el rol o el socio, revoca los tokens: las sesiones abiertas no pueden
     * seguir mostrando los datos de la ficha anterior.
     *
     * @param  array{nombre_usuario?: string, rol?: string, id_socio?: int|null}  $datos
     */
    public function modificar(array $datos, Usuario $responsable): void
    {
        $rol = $datos['rol'] ?? $this->rol;

        if ($this->is($responsable) && $rol !== self::ROL_ADMINISTRADOR) {
            throw ReglaNegocioException::con('Un administrador no puede quitarse a sí mismo ese rol.');
        }

        $idSocio = $rol === self::ROL_SOCIO
            ? (array_key_exists('id_socio', $datos) ? $datos['id_socio'] : $this->id_socio)
            : null;
        $cambiaElAcceso = $rol !== $this->rol || (int) $idSocio !== (int) $this->id_socio;

        $this->fill([
            'nombre_usuario' => $datos['nombre_usuario'] ?? $this->nombre_usuario,
            'rol' => $rol,
            'id_socio' => $idSocio,
        ])->save();

        if ($cambiaElAcceso) {
            $this->cerrarSesiones();
        }
    }

    /**
     * Baja lógica: la cuenta deja de poder ingresar y se cierran sus sesiones.
     */
    public function darDeBaja(Usuario $responsable): void
    {
        if ($this->is($responsable)) {
            throw ReglaNegocioException::con('No es posible dar de baja el usuario con el que se ingresó.');
        }

        if (! $this->activo) {
            throw ReglaNegocioException::con('El usuario ya está dado de baja.');
        }

        $this->forceFill(['activo' => false])->save();
        $this->cerrarSesiones();
    }

    public function reactivar(): void
    {
        if ($this->activo) {
            throw ReglaNegocioException::con('El usuario ya está activo.');
        }

        $this->forceFill(['activo' => true])->save();
    }

    // ====================================
    // PERMISOS
    // ====================================

    /**
     * Permisos que tiene hoy el usuario (App\Support\Permiso).
     *
     * Salen del rol, que se lee de la base en cada pedido: un cambio de rol o una baja se
     * aplican en el pedido siguiente aunque el token siga vigente. Una cuenta inactiva no
     * tiene ninguno, y un socio sin ficha o con la ficha dada de baja tampoco.
     *
     * @return list<string>
     */
    public function permisos(): array
    {
        if (! $this->activo) {
            return [];
        }

        if ($this->esSocio() && ! $this->tieneFichaActiva()) {
            return [];
        }

        return Permiso::delRol($this->rol);
    }

    public function tienePermiso(string $permiso): bool
    {
        return in_array($permiso, $this->permisos(), true);
    }

    /**
     * `true` si la cuenta es de socio y está vinculada a una ficha que no fue dada de
     * baja. Un socio suspendido sí la tiene: entra y consulta, aunque no pueda operar.
     */
    public function tieneFichaActiva(): bool
    {
        return $this->esSocio()
            && $this->socio !== null
            && $this->socio->activo;
    }

    // ====================================
    // RELACIONES
    // ====================================

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class, 'id_socio', 'id_socio');
    }

    // ====================================
    // SCOPES
    // ====================================

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Búsqueda por nombre de usuario o por DNI/apellido/nombres del socio vinculado.
     */
    public function scopeBuscar(Builder $query, ?string $filtro): Builder
    {
        return $query->when($filtro, function (Builder $q, string $filtro) {
            $q->where(function (Builder $q) use ($filtro) {
                $q->where('nombre_usuario', 'like', "%{$filtro}%")
                    ->orWhereHas('socio', fn (Builder $s) => $s->buscar($filtro));
            });
        });
    }

    /**
     * Mismo orden que el legacy: administradores, operadores y socios; luego por nombre.
     */
    public function scopeOrdenadosPorRol(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE rol WHEN ? THEN 1 WHEN ? THEN 2 ELSE 3 END', [self::ROL_ADMINISTRADOR, self::ROL_OPERADOR])
            ->orderBy('nombre_usuario');
    }

    public function getBadgeRolAttribute(): string
    {
        return match ($this->rol) {
            self::ROL_ADMINISTRADOR => 'bg-danger',
            self::ROL_OPERADOR => 'bg-warning text-dark',
            default => 'bg-info',
        };
    }

    // ====================================
    // ROLES
    // ====================================

    public function esAdministrador(): bool
    {
        return $this->rol === self::ROL_ADMINISTRADOR;
    }

    public function esOperador(): bool
    {
        return $this->rol === self::ROL_OPERADOR;
    }

    public function esSocio(): bool
    {
        return $this->rol === self::ROL_SOCIO;
    }

    /**
     * Administrador u Operador: el "personal" de la biblioteca.
     */
    public function esPersonal(): bool
    {
        return $this->esAdministrador() || $this->esOperador();
    }
}
