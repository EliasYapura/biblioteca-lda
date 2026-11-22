/**
 * Sesión de la interfaz web: el token y los datos del usuario, en sessionStorage.
 *
 * sessionStorage dura lo que la pestaña, no se comparte con otras pestañas y no se envía
 * solo en cada pedido como una cookie (docs/api-contrato.md, 1.4 y sección 13).
 *
 * Todo acceso pasa por try/catch: en una ventana privada o con el almacenamiento
 * bloqueado, sessionStorage puede fallar, y entonces simplemente no hay sesión.
 */

const CLAVE = 'biblioteca.sesion';
const CLAVE_AVISO = 'biblioteca.aviso';

/**
 * La sesión guardada, o null si no hay o si el token ya venció.
 *
 * @returns {{token: string, vence_el: ?string, usuario: object, socio: ?object, permisos: string[]} | null}
 */
export function obtenerSesion() {
    let sesion = null;
    try {
        sesion = JSON.parse(sessionStorage.getItem(CLAVE));
    } catch {
        return null;
    }

    if (!sesion?.token) {
        return null;
    }

    if (sesion.vence_el && Date.parse(sesion.vence_el) <= Date.now()) {
        borrarSesion();
        return null;
    }

    return sesion;
}

/**
 * Guarda la respuesta de POST /sesiones.
 */
export function guardarSesion({ token, vence_el, usuario, socio, permisos }) {
    escribir(CLAVE, { token, vence_el, usuario, socio, permisos });
}

/**
 * Actualiza los datos con la respuesta de GET /sesiones/actual, conservando el token.
 * Los permisos salen del rol actual: un cambio de rol se ve en la página siguiente.
 */
export function actualizarSesion({ vence_el, usuario, socio, permisos }) {
    const sesion = obtenerSesion();
    if (sesion) {
        escribir(CLAVE, { ...sesion, vence_el, usuario, socio, permisos });
    }
}

export function borrarSesion() {
    try {
        sessionStorage.removeItem(CLAVE);
    } catch {
        // Sin almacenamiento no hay nada que borrar.
    }
}

export function tienePermiso(permiso) {
    return obtenerSesion()?.permisos?.includes(permiso) ?? false;
}

/**
 * Aviso para mostrar en la página siguiente, por ejemplo después de redirigir.
 */
export function dejarAviso(texto, tipo = 'info') {
    escribir(CLAVE_AVISO, { texto, tipo });
}

/**
 * El aviso que dejó la página anterior, una sola vez.
 *
 * @returns {{texto: string, tipo: string} | null}
 */
export function tomarAviso() {
    try {
        const aviso = JSON.parse(sessionStorage.getItem(CLAVE_AVISO));
        sessionStorage.removeItem(CLAVE_AVISO);
        return aviso;
    } catch {
        return null;
    }
}

function escribir(clave, valor) {
    try {
        sessionStorage.setItem(clave, JSON.stringify(valor));
    } catch {
        // Sin almacenamiento la sesión dura sólo esta página.
    }
}
