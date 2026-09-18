<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Usuario del sistema. Reemplaza al modelo "User" por defecto de Laravel
 * para conservar la tabla "usuarios" del esquema original.
 */
class Usuario extends Authenticatable
{
    use HasFactory;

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
