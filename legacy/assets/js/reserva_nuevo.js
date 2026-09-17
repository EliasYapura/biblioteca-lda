// reserva_nuevo.js

// Variables globales
let socioSeleccionado = null;
let libroSeleccionado = null;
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
              socio,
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
  document.getElementById("socio_nombre").textContent =
    `${socio.apellido}, ${socio.nombres}`;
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
  limpiarLibro();
}

// ====================================
// BÚSQUEDA DE LIBROS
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
      '<div class="p-3 text-muted">No se encontraron libros</div>';
    contenedor.style.display = "block";
    return;
  }

  let html = "";
  libros.forEach((libro) => {
    html += `
            <div class="search-result" onclick='seleccionarLibro(${JSON.stringify(
              libro,
            )})'>
                <strong>${libro.titulo}</strong><br>
                <small>${libro.autor} | ISBN: ${libro.isbn}</small><br>
                <span class="badge bg-info">Total ejemplares: ${
                  libro.ejemplares_disponibles
                }</span>
            </div>
        `;
  });

  contenedor.innerHTML = html;
  contenedor.style.display = "block";
}

function seleccionarLibro(libro) {
  libroSeleccionado = libro;

  // Mostrar libro seleccionado
  document.getElementById("libro_titulo").textContent = libro.titulo;
  document.getElementById("libro_autor").textContent = libro.autor;
  document.getElementById("libro_isbn").textContent = libro.isbn;

  // Ocultar búsqueda y mostrar selección
  document.getElementById("resultados_libro").style.display = "none";
  document.getElementById("buscar_libro").value = "";
  document.getElementById("libro_seleccionado").style.display = "block";

  // Mostrar paso 3 (fechas)
  document.getElementById("paso_fechas").style.display = "block";

  // Limpiar selección de ejemplar anterior si existe
  limpiarEjemplarSeleccionado();
}

function limpiarLibro() {
  libroSeleccionado = null;
  document.getElementById("libro_seleccionado").style.display = "none";
  document.getElementById("buscar_libro").value = "";
  document.getElementById("paso_fechas").style.display = "none";
  limpiarEjemplarSeleccionado();
}

function limpiarEjemplarSeleccionado() {
  ejemplarSeleccionado = null;
  document.getElementById("id_ejemplar").value = "";
  document.getElementById("paso_seleccion_ejemplar").style.display = "none";
  document.getElementById("lista_ejemplares_disponibles").innerHTML = "";
  document.getElementById("botones_accion").style.display = "none";
}

// ====================================
// VALIDACIÓN Y BÚSQUEDA DE EJEMPLARES
// ====================================

function validarFechas() {
  const fechaInicio = document.getElementById("fecha_inicio").value;
  const fechaFin = document.getElementById("fecha_fin").value;
  const alerta = document.getElementById("alerta_fechas");
  const mensajeFechas = document.getElementById("mensaje_fechas");

  // Limpiar selección de ejemplar al cambiar fechas
  limpiarEjemplarSeleccionado();

  if (!fechaInicio || !fechaFin) {
    alerta.style.display = "none";
    return false;
  }

  const inicio = new Date(fechaInicio);
  const fin = new Date(fechaFin);
  const hoy = new Date();
  hoy.setHours(0, 0, 0, 0);

  // Validar que fecha inicio no sea anterior a hoy
  if (inicio < hoy) {
    mensajeFechas.textContent =
      "La fecha de inicio no puede ser anterior a hoy";
    alerta.style.display = "block";
    return false;
  }

  // Validar que fecha fin sea posterior a fecha inicio
  if (fin <= inicio) {
    mensajeFechas.textContent =
      "La fecha de fin debe ser posterior a la fecha de inicio";
    alerta.style.display = "block";
    return false;
  }

  // Si las fechas son válidas, ocultar alerta
  alerta.style.display = "none";

  // Buscar ejemplares disponibles si ya hay libro seleccionado
  if (libroSeleccionado) {
    buscarEjemplaresDisponibles(
      libroSeleccionado.id_libro,
      fechaInicio,
      fechaFin,
    );
  }

  return true;
}

function buscarEjemplaresDisponibles(idLibro, fechaInicio, fechaFin) {
  const url = `buscar_ejemplares_disponibles.php?id_libro=${idLibro}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;

  fetch(url)
    .then((response) => response.json())
    .then((ejemplares) => {
      mostrarEjemplaresDisponibles(ejemplares);
    })
    .catch((error) => {
      console.error("Error:", error);
      alert("Error al buscar ejemplares disponibles");
    });
}

function mostrarEjemplaresDisponibles(ejemplares) {
  const contenedor = document.getElementById("lista_ejemplares_disponibles");
  const paso = document.getElementById("paso_seleccion_ejemplar");

  if (ejemplares.length === 0) {
    contenedor.innerHTML = `
      <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        <strong>No hay ejemplares disponibles</strong> en el rango de fechas seleccionado.
        Por favor, intente con otras fechas.
      </div>
    `;
    paso.style.display = "block";
    document.getElementById("botones_accion").style.display = "none";
    return;
  }

  let html = '<div class="row g-3">';

  ejemplares.forEach((ejemplar) => {
    const observacion = ejemplar.observacion || "Sin observaciones";

    html += `
      <div class="col-md-6">
        <div class="card border-success h-100">
          <div class="card-body">
            <h6 class="card-title">
              <i class="bi bi-bookmark-check text-success"></i>
              <strong>Código:</strong> <code>${ejemplar.codigo_ejemplar}</code>
            </h6>
            <p class="card-text mb-2">
              <small><strong>Observación:</strong> ${observacion}</small>
            </p>
            <button type="button" 
                    class="btn btn-success btn-sm w-100"
                    onclick='seleccionarEjemplar(${JSON.stringify(ejemplar)})'>
              <i class="bi bi-check-circle"></i> Seleccionar este ejemplar
            </button>
          </div>
        </div>
      </div>
    `;
  });

  html += "</div>";

  contenedor.innerHTML = html;
  paso.style.display = "block";
}

function seleccionarEjemplar(ejemplar) {
  ejemplarSeleccionado = ejemplar;
  document.getElementById("id_ejemplar").value = ejemplar.id_ejemplar;

  // Resaltar el ejemplar seleccionado
  const contenedor = document.getElementById("lista_ejemplares_disponibles");
  const cards = contenedor.querySelectorAll(".card");

  cards.forEach((card) => {
    card.classList.remove("border-primary", "border-3");
    card.classList.add("border-success");
    const btn = card.querySelector("button");
    if (btn) {
      btn.classList.remove("btn-primary");
      btn.classList.add("btn-success");
      btn.innerHTML =
        '<i class="bi bi-check-circle"></i> Seleccionar este ejemplar';
    }
  });

  // Resaltar el seleccionado
  const btnSeleccionado = event.target.closest("button");
  const cardSeleccionada = btnSeleccionado.closest(".card");

  cardSeleccionada.classList.remove("border-success");
  cardSeleccionada.classList.add("border-primary", "border-3");

  btnSeleccionado.classList.remove("btn-success");
  btnSeleccionado.classList.add("btn-primary");
  btnSeleccionado.innerHTML =
    '<i class="bi bi-check-circle-fill"></i> Ejemplar seleccionado';

  // Mostrar botones de acción
  document.getElementById("botones_accion").style.display = "flex";

  // Scroll suave hacia los botones
  document.getElementById("botones_accion").scrollIntoView({
    behavior: "smooth",
    block: "nearest",
  });
}

// ====================================
// VALIDACIÓN DEL FORMULARIO
// ====================================

function validarFormulario() {
  console.log("=== VALIDAR FORMULARIO ===");
  console.log("socioSeleccionado:", socioSeleccionado);
  console.log("libroSeleccionado:", libroSeleccionado);
  console.log("ejemplarSeleccionado:", ejemplarSeleccionado);

  const idSocio = document.getElementById("id_socio").value;
  const idEjemplar = document.getElementById("id_ejemplar").value;

  console.log("Campo id_socio:", idSocio);
  console.log("Campo id_ejemplar:", idEjemplar);

  if (!socioSeleccionado) {
    alert("Debe seleccionar un socio");
    return false;
  }

  if (!libroSeleccionado) {
    alert("Debe seleccionar un libro");
    return false;
  }

  const fechaInicio = document.getElementById("fecha_inicio").value;
  const fechaFin = document.getElementById("fecha_fin").value;

  if (!fechaInicio || !fechaFin) {
    alert("Debe seleccionar las fechas de reserva");
    return false;
  }

  // NO llamar a validarFechas() aquí porque puede dar false positivo
  // Las fechas ya fueron validadas cuando se eligieron

  if (!ejemplarSeleccionado) {
    console.error("ERROR: ejemplarSeleccionado es null");
    alert("Debe seleccionar un ejemplar disponible");
    return false;
  }

  if (!idEjemplar) {
    console.error("ERROR: Campo id_ejemplar está vacío");
    alert("Error: El ejemplar no se ha registrado correctamente");
    return false;
  }

  console.log("Validación OK - Enviando formulario");
  return true;
}
