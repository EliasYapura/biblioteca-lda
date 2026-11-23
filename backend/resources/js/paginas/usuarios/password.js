/**
 * Contraseña nueva para un usuario (usuarios/password.blade.php):
 * PUT /api/v1/usuarios/{id}/password. La API cierra todas las sesiones del usuario.
 */

import { api, irAlIngreso } from '../../api/cliente';
import { borrarSesion, dejarAviso, obtenerSesion } from '../../api/sesion';
import { limpiarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';
import { datosDelFormulario } from '../../ui/formulario';
import { rellenar } from '../../ui/plantillas';

const formulario = document.getElementById('form-password');
const idUsuario = formulario.dataset.idUsuario;
let nombre = '';

if (obtenerSesion()) {
    formulario.addEventListener('submit', guardar);
    cargar();
}

async function cargar() {
    try {
        const { data: usuario } = await api.obtener(`/usuarios/${idUsuario}`);
        nombre = usuario.nombre_usuario;
        rellenar(document.querySelector('.card-header'), usuario);
    } catch (error) {
        mostrarError(error);
    }
}

function guardar(evento) {
    evento.preventDefault();
    limpiarErrores(formulario);

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            await api.reemplazar(`/usuarios/${idUsuario}/password`, datosDelFormulario(formulario));

            // La API cierra todas las sesiones del usuario: si es el propio, también esta.
            if (Number(idUsuario) === obtenerSesion()?.usuario.id_usuario) {
                borrarSesion();
                irAlIngreso('La contraseña se cambió y se cerraron las sesiones. Es necesario ingresar con la nueva.');
                return;
            }

            dejarAviso(`Contraseña de "${nombre}" actualizada.`, 'success');
            window.location.assign('/usuarios');
        } catch (error) {
            formulario.reset();
            mostrarError(error, formulario);
        }
    });
}
