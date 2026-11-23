/**
 * Perfil del socio (portal/perfil.blade.php): GET /api/v1/cuenta y las imágenes del propio
 * DNI (GET /api/v1/cuenta/dni/{lado}), que se piden con el token y se muestran como blob.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { mostrarEstadoDeLaCuenta } from '../../comun/portal';
import { mostrarError } from '../../ui/avisos';
import { fecha, nombreCompleto } from '../../ui/formato';
import { mostrarImagenProtegida } from '../../ui/formulario';
import { mostrarEstado, rellenar } from '../../ui/plantillas';

const perfil = document.getElementById('perfil');

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    try {
        const { data: { socio } } = await api.obtener('/cuenta');

        mostrarEstadoDeLaCuenta(socio.estado_cuenta.resumen);
        rellenar(perfil, socio, {
            nombre_completo: nombreCompleto,
            tipo_etiqueta: (s) => (s.tipo === 'alumno' ? 'Alumno' : 'Profesor'),
            etiqueta_carreras: (s) => (s.tipo === 'alumno' ? 'Carreras' : 'Materias a cargo'),
            domicilio_completo: (s) => `${s.domicilio}, ${s.localidad}, ${s.provincia}`,
            alta: (s) => fecha(s.fecha_alta),
        });
        mostrarEstado(perfil, 'datos');

        perfil.querySelectorAll('[data-lado]').forEach((contenedor) => {
            const lado = contenedor.dataset.lado;
            const sinImagen = contenedor.querySelector('[data-sin-imagen]');
            if (!socio.dni_cargado[lado]) {
                sinImagen.classList.remove('d-none');
                return;
            }

            const enlace = contenedor.querySelector('[data-con-imagen]');
            mostrarImagenProtegida(enlace.querySelector('img'), `/cuenta/dni/${lado}`, enlace)
                .then(() => enlace.classList.remove('d-none'))
                .catch(() => sinImagen.classList.remove('d-none'));
        });
    } catch (error) {
        mostrarEstado(perfil, 'error');
        mostrarError(error);
    }
}
