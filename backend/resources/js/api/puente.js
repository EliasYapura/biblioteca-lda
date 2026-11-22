/**
 * PUENTE TRANSITORIO (etapa 3, hito 6) — se borra junto con AuthController::puente.
 *
 * Mientras haya páginas que todavía no obtienen sus datos de la API, siguen necesitando
 * la sesión de Laravel. Con el token recién obtenido se abre esa sesión, sin volver a
 * enviar la contraseña, y se cierra al salir.
 */

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

/**
 * @param {string} token
 */
export async function abrirSesionWeb(token) {
    const respuesta = await fetch('/login/puente', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
            'X-CSRF-TOKEN': csrf(),
        },
    });

    if (!respuesta.ok) {
        throw new Error(`No se pudo abrir la sesión web (${respuesta.status}).`);
    }
}
