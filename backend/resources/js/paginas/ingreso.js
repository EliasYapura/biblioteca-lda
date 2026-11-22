/**
 * Página de ingreso: POST /api/v1/sesiones con cliente "web" (docs/api-contrato.md, 4.2).
 */

import { api } from '../api/cliente';
import { abrirSesionWeb } from '../api/puente';
import { guardarSesion, tomarAviso } from '../api/sesion';
import { limpiarErrores, mientrasEspera, mostrarAviso, mostrarError } from '../ui/avisos';

const formulario = document.getElementById('form-ingreso');

const aviso = tomarAviso();
if (aviso) {
    mostrarAviso(aviso.texto, aviso.tipo);
}

formulario?.addEventListener('submit', (evento) => {
    evento.preventDefault();
    limpiarErrores(formulario);

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            const { data } = await api.enviar('/sesiones', {
                nombre_usuario: formulario.nombre_usuario.value,
                password: formulario.password.value,
                cliente: 'web',
                dispositivo: nombreDelNavegador(),
            }, { conSesion: false });

            guardarSesion(data);
            await abrirSesionWeb(data.token);
            window.location.assign('/');
        } catch (error) {
            formulario.password.value = '';
            mostrarError(error, formulario);
        }
    });
});

/**
 * Identifica el token en la base, p. ej. "Firefox en Windows". No hace falta precisión:
 * sólo sirve para reconocer de dónde es cada sesión.
 */
function nombreDelNavegador() {
    const agente = navigator.userAgent;
    const navegador = [['Edg/', 'Edge'], ['OPR/', 'Opera'], ['Firefox/', 'Firefox'], ['Chrome/', 'Chrome'], ['Safari/', 'Safari']]
        .find(([marca]) => agente.includes(marca))?.[1] ?? 'Navegador';
    const sistema = [['Windows', 'Windows'], ['Android', 'Android'], ['iPhone', 'iOS'], ['Mac OS', 'macOS'], ['Linux', 'Linux']]
        .find(([marca]) => agente.includes(marca))?.[1];

    return sistema ? `${navegador} en ${sistema}` : navegador;
}
