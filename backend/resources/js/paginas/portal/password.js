/**
 * Cambio de la propia contraseña del socio (portal/password.blade.php):
 * PUT /api/v1/cuenta/password, con la contraseña actual. La API cierra las demás sesiones
 * y conserva la de esta pestaña.
 */

import { api } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { limpiarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';
import { datosDelFormulario } from '../../ui/formulario';

const formulario = document.getElementById('form-password');

if (obtenerSesion()) {
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        limpiarErrores(formulario);

        mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
            try {
                await api.reemplazar('/cuenta/password', datosDelFormulario(formulario));
                dejarAviso('La contraseña fue actualizada correctamente. Se cerraron las demás sesiones, como la de la aplicación.', 'success');
                window.location.assign('/mi-cuenta/perfil');
            } catch (error) {
                formulario.reset();
                mostrarError(error, formulario);
            }
        });
    });
}
