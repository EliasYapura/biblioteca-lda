/**
 * Documentación navegable de la API: Swagger UI sobre docs/openapi.yaml.
 *
 * El token que se pega en "Authorize" queda sólo en la memoria de la página: no se guarda
 * en el navegador (persistAuthorization desactivado), así que recargar lo descarta.
 */

import SwaggerUI from 'swagger-ui-dist/swagger-ui-es-bundle.js';
import 'swagger-ui-dist/swagger-ui.css';

const contenedor = document.getElementById('documentacion-api');

SwaggerUI({
    domNode: contenedor,
    url: contenedor.dataset.especificacion,
    deepLinking: true,
    persistAuthorization: false,
    displayRequestDuration: true,
    tryItOutEnabled: false,
    defaultModelsExpandDepth: 0,
});
