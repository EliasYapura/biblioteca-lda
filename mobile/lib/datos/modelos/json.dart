/// Conversiones comunes al leer las respuestas de la API.
library;

/// Desfase horario al final de una fecha ISO 8601: `-03:00`, `+00:00` o `Z`.
final RegExp _desfase = RegExp(r'(Z|[+-]\d{2}:?\d{2})$');

/// Fecha de la API en **hora de la biblioteca**. `null` si no hay fecha.
///
/// El servidor manda las fechas en ISO 8601 con el desfase de su zona, que es la de la
/// biblioteca (`2026-11-17T18:00:00-03:00`). Se toma la hora del reloj tal como viene
/// y se descarta el desfase: "vence a las 18:00" es la hora en que cierra la
/// biblioteca, y tiene que leerse así aunque el teléfono esté configurado en otra zona.
/// Convertirla a la hora del teléfono mostraría, en uno configurado en UTC, que el
/// préstamo vence a las 21:00.
///
/// Es la misma convención que usan los datos locales y las reglas de la aplicación,
/// que trabajan con fechas sin zona en hora de la biblioteca.
DateTime? fechaDesdeJson(Object? valor) {
  if (valor is! String) return null;

  return DateTime.parse(valor.replaceFirst(_desfase, ''));
}
