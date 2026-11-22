/**
 * Alta y edición de socios (socios/create.blade.php y socios/edit.blade.php).
 *
 * - Alta: POST /api/v1/socios (multipart), con los datos y las dos imágenes del DNI.
 * - Edición: PATCH /api/v1/socios/{id} con los datos (JSON) y, si se eligieron imágenes
 *   nuevas, POST /api/v1/socios/{id}/dni. PHP no interpreta multipart en PATCH: por eso
 *   las imágenes tienen su propio recurso (docs/api-contrato.md, sección 13).
 */

import { api } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { limpiarErrores, marcarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';
import { nombreCompleto } from '../../ui/formato';
import { cargarEnFormulario, datosDelFormulario, mostrarImagenProtegida } from '../../ui/formulario';
import { rellenar } from '../../ui/plantillas';

/** Mismo límite que StoreSocioRequest: el servidor vuelve a validar. */
const TAMANIO_MAXIMO = 5 * 1024 * 1024;

const formulario = document.getElementById('form-socio');
const idSocio = formulario.dataset.idSocio;

if (obtenerSesion()) {
    conectarTipo();
    conectarVistaPrevia();
    formulario.addEventListener('submit', guardar);

    if (idSocio) {
        cargar();
    }
}

async function cargar() {
    try {
        const { data: socio } = await api.obtener(`/socios/${idSocio}`);

        cargarEnFormulario(formulario, socio);
        actualizarEtiquetaDeCarreras();
        rellenar(document.querySelector('.card-header'), socio, { nombre_completo: nombreCompleto });

        formulario.querySelectorAll('[data-lado]').forEach((contenedor) => {
            const lado = contenedor.dataset.lado;
            const actual = contenedor.querySelector('[data-imagen-actual]');
            if (socio.dni_cargado[lado]) {
                mostrarImagenProtegida(actual.querySelector('img'), `/socios/${idSocio}/dni/${lado}`)
                    .then(() => actual.classList.remove('d-none'))
                    .catch(() => {});
            }
        });
    } catch (error) {
        mostrarError(error);
    }
}

function guardar(evento) {
    evento.preventDefault();
    limpiarErrores(formulario);

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            if (idSocio) {
                await api.modificar(`/socios/${idSocio}`, datosDelFormulario(formulario));
                await subirImagenesNuevas();
                dejarAviso('Socio actualizado exitosamente.', 'success');
            } else {
                await api.enviar('/socios', new FormData(formulario));
                dejarAviso('Socio creado exitosamente.', 'success');
            }
            window.location.assign('/socios');
        } catch (error) {
            mostrarError(error, formulario);
        }
    });
}

async function subirImagenesNuevas() {
    const imagenes = new FormData();
    ['dni_frente', 'dni_dorso'].forEach((campo) => {
        const archivo = formulario.elements.namedItem(campo).files[0];
        if (archivo) {
            imagenes.append(campo, archivo);
        }
    });

    if ([...imagenes.keys()].length > 0) {
        await api.enviar(`/socios/${idSocio}/dni`, imagenes);
    }
}

function conectarTipo() {
    formulario.tipo.addEventListener('change', actualizarEtiquetaDeCarreras);
}

function actualizarEtiquetaDeCarreras() {
    const profesor = formulario.tipo.value === 'profesor';
    document.getElementById('label_carreras_materias').textContent = profesor ? 'Materias a cargo' : 'Carreras';
    formulario.carreras_o_materias.placeholder = profesor
        ? 'Ej: Programación I, Base de Datos'
        : 'Ej: Ingeniería en Sistemas, Licenciatura en Administración';
}

/**
 * Vista previa y verificación rápida de las imágenes (el servidor vuelve a validar).
 */
function conectarVistaPrevia() {
    formulario.querySelectorAll('input[type=file][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const vista = document.getElementById(input.dataset.preview);
            vista.replaceChildren();
            limpiarErrores(formulario);

            const archivo = input.files[0];
            if (!archivo) {
                return;
            }

            if (archivo.size > TAMANIO_MAXIMO || !/\.(jpe?g)$/i.test(archivo.name)) {
                marcarErrores(formulario, { [input.name]: ['La imagen debe ser JPG/JPEG y no superar los 5MB.'] });
                input.value = '';
                return;
            }

            const img = document.createElement('img');
            img.src = URL.createObjectURL(archivo);
            img.alt = 'Vista previa';
            img.className = 'img-thumbnail';
            img.style.maxHeight = '150px';
            vista.append(img);
        });
    });
}
