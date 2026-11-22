<?php

namespace App\Support;

use App\Models\Usuario;

/**
 * Permisos del sistema y qué rol tiene cada uno (docs/api-contrato.md, sección 3).
 *
 * Los roles son fijos, así que los permisos también: no hay tablas de permisos. Este es
 * el único lugar donde se decide qué puede hacer cada rol. De acá salen los Gates que
 * protegen las rutas (AppServiceProvider) y la lista que la API devuelve a los
 * clientes para armar sus menús.
 */
final class Permiso
{
    public const CIRCULACION_CONSULTAR = 'circulacion.consultar';

    public const CUENTA_PROPIA = 'cuenta.propia';

    public const PANEL_CONSULTAR = 'panel.consultar';

    public const SOCIOS_GESTIONAR = 'socios.gestionar';

    public const LIBROS_GESTIONAR = 'libros.gestionar';

    public const PRESTAMOS_GESTIONAR = 'prestamos.gestionar';

    public const RESERVAS_GESTIONAR = 'reservas.gestionar';

    public const SOLICITUDES_RESOLVER = 'solicitudes.resolver';

    public const USUARIOS_GESTIONAR = 'usuarios.gestionar';

    public const CONFIGURACION_GESTIONAR = 'configuracion.gestionar';

    /** Lo que comparten el administrador y el operador: la atención de la biblioteca. */
    private const PERSONAL = [
        self::CIRCULACION_CONSULTAR,
        self::PANEL_CONSULTAR,
        self::SOCIOS_GESTIONAR,
        self::LIBROS_GESTIONAR,
        self::PRESTAMOS_GESTIONAR,
        self::RESERVAS_GESTIONAR,
        self::SOLICITUDES_RESOLVER,
    ];

    /** @var array<string, list<string>> */
    private const POR_ROL = [
        Usuario::ROL_ADMINISTRADOR => [
            ...self::PERSONAL,
            self::USUARIOS_GESTIONAR,
            self::CONFIGURACION_GESTIONAR,
        ],
        Usuario::ROL_OPERADOR => self::PERSONAL,
        Usuario::ROL_SOCIO => [
            self::CIRCULACION_CONSULTAR,
            self::CUENTA_PROPIA,
        ],
    ];

    /**
     * Todos los permisos, para definir un Gate por cada uno.
     *
     * @return list<string>
     */
    public static function todos(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::POR_ROL))));
    }

    /**
     * Permisos que corresponden a un rol, sin mirar el estado de la cuenta.
     *
     * @return list<string>
     */
    public static function delRol(string $rol): array
    {
        return self::POR_ROL[$rol] ?? [];
    }
}
