/**
 * Configuración de la biblioteca (configuracion/edit.blade.php), sólo para el
 * administrador: GET y PATCH /api/v1/configuracion con los dos plazos.
 */

import { api } from '../api/cliente';
import { dejarAviso, obtenerSesion } from '../api/sesion';
import { limpiarErrores, mientrasEspera, mostrarError } from '../ui/avisos';
import { cargarEnFormulario } from '../ui/formulario';

const formulario = document.getElementById('form-configuracion');

if (obtenerSesion()) {
    formulario.addEventListener('submit', guardar);
    cargar();
}

async function cargar() {
    try {
        const { data } = await api.obtener('/configuracion');
        cargarEnFormulario(formulario, data);
    } catch (error) {
        mostrarError(error);
    }
}

function guardar(evento) {
    evento.preventDefault();
    limpiarErrores(formulario);

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            await api.modificar('/configuracion', {
                suspension_dias: formulario.suspension_dias.value,
                novedad_dias: formulario.novedad_dias.value,
            });
            dejarAviso('Configuración actualizada.', 'success');
            window.location.reload();
        } catch (error) {
            mostrarError(error, formulario);
        }
    });
}
