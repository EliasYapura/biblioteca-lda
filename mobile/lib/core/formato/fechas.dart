import 'package:intl/intl.dart';

/// Formato de fechas de la aplicación. Locale `es_AR`, fechas en `dd/mm/aaaa` (RNF-02).
class Fechas {
  const Fechas._();

  static final DateFormat _corta = DateFormat('dd/MM/yyyy', 'es_AR');
  static final DateFormat _conHora = DateFormat('dd/MM/yyyy HH:mm', 'es_AR');
  static final DateFormat _diaYMes = DateFormat("d 'de' MMMM", 'es_AR');

  /// `15/01/2026`
  static String corta(DateTime fecha) => _corta.format(fecha);

  /// `15/01/2026 18:00`
  static String conHora(DateTime fecha) => _conHora.format(fecha);

  /// `15 de enero`
  static String diaYMes(DateTime fecha) => _diaYMes.format(fecha);

  /// `Lunes 15/01/2026 18:00`, igual que `DiasHabiles::formatear()` del backend.
  static String completa(DateTime fecha) {
    const dias = [
      'Lunes',
      'Martes',
      'Miércoles',
      'Jueves',
      'Viernes',
      'Sábado',
      'Domingo',
    ];

    return '${dias[fecha.weekday - 1]} ${conHora(fecha)}';
  }

  /// Texto relativo para vencimientos y plazos: `hoy`, `mañana`, `en 3 días`,
  /// `hace 2 días`.
  static String relativo(int dias) {
    if (dias == 0) return 'hoy';
    if (dias == 1) return 'mañana';
    if (dias == -1) return 'ayer';
    if (dias > 1) return 'en $dias días';

    return 'hace ${-dias} días';
  }
}
