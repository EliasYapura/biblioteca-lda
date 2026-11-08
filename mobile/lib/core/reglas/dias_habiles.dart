/// Cálculo de fechas de préstamo.
///
/// Espejo de `App\Support\DiasHabiles` del backend Laravel, que a su vez migró
/// `legacy/utils/fecha_helper.php`. Los días hábiles son de lunes a viernes; no se
/// contemplan feriados, igual que en el sistema original.
///
/// Esta clase replica deliberadamente una regla del servidor. Sirve para anticiparle al
/// socio la fecha de vencimiento antes de confirmar una operación; la fecha que vale es
/// la que calcula el backend.
class DiasHabiles {
  const DiasHabiles._();

  /// Plazo de préstamo, en días hábiles.
  static const int diasPrestamo = 7;

  /// Hora de cierre de la biblioteca: todo préstamo vence a las 18:00.
  static const int horaCierre = 18;

  /// Suma [diasPrestamo] días hábiles a la fecha de retiro. El día del retiro no se
  /// cuenta: se avanza día por día desde el siguiente.
  static DateTime calcularFechaVencimiento(DateTime fechaRetiro) {
    var fecha = fechaRetiro;
    var habiles = 0;

    while (habiles < diasPrestamo) {
      fecha = _diaSiguiente(fecha);
      if (esDiaHabil(fecha)) habiles++;
    }

    return DateTime(fecha.year, fecha.month, fecha.day, horaCierre);
  }

  static bool esDiaHabil(DateTime fecha) =>
      fecha.weekday >= DateTime.monday && fecha.weekday <= DateTime.friday;

  /// `true` si [momento] (por omisión, ahora) es posterior al vencimiento.
  static bool estaVencido(DateTime fechaVencimiento, [DateTime? momento]) =>
      (momento ?? DateTime.now()).isAfter(fechaVencimiento);

  /// Días corridos de retraso, con las fechas normalizadas a medianoche. 0 si no hay
  /// retraso.
  static int diasRetraso(DateTime fechaVencimiento, [DateTime? momento]) {
    final comparar = momento ?? DateTime.now();
    if (!estaVencido(fechaVencimiento, comparar)) return 0;

    return _soloFecha(comparar).difference(_soloFecha(fechaVencimiento)).inDays;
  }

  /// Días corridos que faltan para el vencimiento. Negativo si ya venció.
  static int diasHastaVencimiento(DateTime fechaVencimiento, [DateTime? momento]) {
    final comparar = momento ?? DateTime.now();

    return _soloFecha(fechaVencimiento).difference(_soloFecha(comparar)).inDays;
  }

  /// Avanza un día sin usar [Duration], para no depender de la duración real del día.
  static DateTime _diaSiguiente(DateTime fecha) => DateTime(
    fecha.year,
    fecha.month,
    fecha.day + 1,
    fecha.hour,
    fecha.minute,
    fecha.second,
  );

  static DateTime _soloFecha(DateTime fecha) =>
      DateTime(fecha.year, fecha.month, fecha.day);
}
