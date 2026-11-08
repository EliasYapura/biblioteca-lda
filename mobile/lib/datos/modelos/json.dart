/// Conversiones comunes al leer las respuestas de la API.
library;

/// Fecha ISO 8601 de la API, en la hora local del dispositivo. `null` si no hay fecha.
DateTime? fechaDesdeJson(Object? valor) =>
    valor is String ? DateTime.parse(valor).toLocal() : null;
