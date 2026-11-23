/**
 * Roles y estado de las cuentas, con los mismos colores que el mostrador
 * (Usuario::badge_rol).
 */

export const ROLES = {
    administrador: { etiqueta: 'Administrador', clase: 'bg-danger' },
    operador: { etiqueta: 'Operador', clase: 'bg-warning text-dark' },
    socio: { etiqueta: 'Socio', clase: 'bg-info' },
};

/**
 * Qué puede hacer cada rol, en palabras (docs/api-contrato.md, sección 3).
 */
export const PERMISOS_DEL_ROL = {
    administrador: 'Acceso total: socios, libros, préstamos, reservas, informes, gestión de usuarios y configuración.',
    operador: 'Socios, libros, préstamos, reservas e informes. Sin acceso a la gestión de usuarios ni a la configuración.',
    socio: 'Solo consulta de su perfil, sus préstamos y sus reservas; puede reservar libros.',
};

export function rolDe(usuario) {
    return ROLES[usuario.rol] ?? { etiqueta: usuario.rol, clase: 'bg-secondary' };
}

export function estadoDeLaCuenta(usuario) {
    return usuario.activo ? { etiqueta: 'Activo', clase: 'bg-success' } : { etiqueta: 'Inactivo', clase: 'bg-secondary' };
}
