// Variables globales
let socioSeleccionado = null;
let ejemplarSeleccionado = null;
let timeoutBusqueda = null;

// ====================================
// BÚSQUEDA DE SOCIOS
// ====================================

document.getElementById("buscar_socio").addEventListener("input", function () {
  const termino = this.value.trim();

  // Limpiar timeout anterior
  clearTimeout(timeoutBusqueda);

  // Solo buscar si hay al menos 3 caracteres
  if (termino.length < 3) {
    document.getElementById("resultados_socio").style.display = "none";
    return;
  }

  // Esperar 500ms antes de buscar (debounce)
  timeoutBusqueda = setTimeout(() => {
    buscarSocios(termino);
  }, 500);
});

function buscarSocios(termino) {
  fetch(`buscar_socio.php?q=${encodeURIComponent(termino)}`)
    .then((response) => response.json())
    .then((data) => {
      mostrarResultadosSocios(data);
    })
    .catch((error) => {
      console.error("Error:", error);
    });
}

function mostrarResultadosSocios(socios) {
  const contenedor = document.getElementById("resultados_socio");

  if (socios.length === 0) {
    contenedor.innerHTML =
      '<div class="p-3 text-muted">No se encontraron socios</div>';
    contenedor.style.display = "block";
    return;
  }

  let html = "";
  socios.forEach((socio) => {
    const claseAdvertencia = socio.sancionado ? "border-danger" : "";
    const badgeSancionado = socio.sancionado
      ? '<span class="badge bg-danger">SANCIONADO</span>'
      : "";

    html += `
            <div class="search-result ${claseAdvertencia}" onclick='seleccionarSocio(${JSON.stringify(
      socio
    )})'>
                <strong>${socio.apellido}, ${
      socio.nombres
    }</strong> ${badgeSancionado}<br>
                <small>DNI: ${socio.dni} | Préstamos activos: ${
      socio.prestamos_activos
    }</small>
            </div>
        `;
  });

  contenedor.innerHTML = html;
  contenedor.style.display = "block";
}

function seleccionarSocio(socio) {
  socioSeleccionado = socio;

  // Llenar campos ocultos
  document.getElementById("id_socio").value = socio.id_socio;

  // Mostrar socio seleccionado
  document.getElementById(
    "socio_nombre"
  ).textContent = `${socio.apellido}, ${socio.nombres}`;
  document.getElementById("socio_dni").textContent = socio.dni;
  document.getElementById("socio_prestamos").textContent =
    socio.prestamos_activos;

  // Ocultar búsqueda y mostrar selección
  document.getElementById("resultados_socio").style.display = "none";
  document.getElementById("buscar_socio").value = "";
  document.getElementById("socio_seleccionado").style.display = "block";

  // Mostrar paso 2
  document.getElementById("paso_ejemplar").style.display = "block";
}

function limpiarSocio() {
  socioSeleccionado = null;
  document.getElementById("id_socio").value = "";
  document.getElementById("socio_seleccionado").style.display = "none";
  document.getElementById("buscar_socio").value = "";

  // Ocultar pasos siguientes
  document.getElementById("paso_ejemplar").style.display = "none";
  limpiarEjemplar();
}

// ====================================
// BÚSQUEDA DE LIBROS Y EJEMPLARES
// ====================================

document.getElementById("buscar_libro").addEventListener("input", function () {
  const termino = this.value.trim();

  clearTimeout(timeoutBusqueda);

  if (termino.length < 3) {
    document.getElementById("resultados_libro").style.display = "none";
    return;
  }

  timeoutBusqueda = setTimeout(() => {
    buscarLibros(termino);
  }, 500);
});

function buscarLibros(termino) {
  fetch(`buscar_libro.php?q=${encodeURIComponent(termino)}`)
    .then((response) => response.json())
    .then((data) => {
      mostrarResultadosLibros(data);
    })
    .catch((error) => {
      console.error("Error:", error);
    });
}

function mostrarResultadosLibros(libros) {
  const contenedor = document.getElementById("resultados_libro");

  if (libros.length === 0) {
    contenedor.innerHTML =
      '<div class="p-3 text-muted">No se encontraron libros disponibles</div>';
    contenedor.style.display = "block";
    return;
  }

  let html = "";
  libros.forEach((libro) => {
    const disponibles = libro.ejemplares_disponibles;
    const badgeColor = disponibles > 0 ? "success" : "danger";

    html += `
            <div class="search-result" onclick='seleccionarLibro(${JSON.stringify(
              libro
            )})'>
                <strong>${libro.titulo}</strong><br>
                <small>${libro.autor} | ISBN: ${libro.isbn}</small><br>
                <span class="badge bg-${badgeColor}">Disponibles: ${disponibles}</span>
            </div>
        `;
  });

  contenedor.innerHTML = html;
  contenedor.style.display = "block";
}

function seleccionarLibro(libro) {
  if (libro.ejemplares_disponibles === 0) {
    alert("Este libro no tiene ejemplares disponibles en este momento");
    return;
  }

  // Obtener el primer ejemplar disponible
  fetch(`obtener_ejemplar_disponible.php?id_libro=${libro.id_libro}`)
    .then((response) => response.json())
    .then((ejemplar) => {
      if (ejemplar) {
        seleccionarEjemplar(libro, ejemplar);
      } else {
        alert("No se pudo obtener un ejemplar disponible");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      alert("Error al obtener ejemplar disponible");
    });
}

function seleccionarEjemplar(libro, ejemplar) {
  ejemplarSeleccionado = ejemplar;

  // Llenar campos ocultos
  document.getElementById("id_ejemplar").value = ejemplar.id_ejemplar;

  // Mostrar ejemplar seleccionado
  document.getElementById("libro_titulo").textContent = libro.titulo;
  document.getElementById("libro_autor").textContent = libro.autor;
  document.getElementById("libro_isbn").textContent = libro.isbn;
  document.getElementById("ejemplar_codigo").textContent =
    ejemplar.codigo_ejemplar;

  // Ocultar búsqueda y mostrar selección
  document.getElementById("resultados_libro").style.display = "none";
  document.getElementById("buscar_libro").value = "";
  document.getElementById("ejemplar_seleccionado").style.display = "block";

  // Mostrar paso 3 y botones
  document.getElementById("paso_tipo").style.display = "block";
  document.getElementById("botones_accion").style.display = "flex";
}

function limpiarEjemplar() {
  ejemplarSeleccionado = null;
  document.getElementById("id_ejemplar").value = "";
  document.getElementById("ejemplar_seleccionado").style.display = "none";
  document.getElementById("buscar_libro").value = "";
  document.getElementById("paso_tipo").style.display = "none";
  document.getElementById("botones_accion").style.display = "none";
}

// ====================================
// VALIDACIÓN DEL FORMULARIO
// ====================================

function validarFormulario() {
  if (!socioSeleccionado) {
    alert("Debe seleccionar un socio");
    return false;
  }

  if (!ejemplarSeleccionado) {
    alert("Debe seleccionar un ejemplar");
    return false;
  }

  return true;
}
