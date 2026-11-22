import '../../datos/modelos/ejemplar.dart';
import '../../datos/modelos/prestamo.dart';
import '../../datos/modelos/reserva.dart';
import '../../datos/modelos/socio.dart';
import '../formato/fechas.dart';
import 'dias_habiles.dart';

/// Reglas de negocio de la biblioteca que la aplicación necesita conocer.
///
/// Son un espejo de `PrestamoService`, `ReservaService` y `Prestamo::motivoNoRenovable()`
/// del backend. Están concentradas acá, y no repartidas entre pantallas, por dos razones:
///
/// 1. Son **validación de conveniencia, no de seguridad**: sirven para no ofrecerle al
///    socio una acción que el servidor va a rechazar, y para explicarle por qué no puede
///    hacerla. La validación que decide es siempre la del backend (RNF-04).
/// 2. Quedan identificadas como duplicación deliberada. En la Etapa 3, cuando cada
///    operación se valide contra la API, está explícito qué lógica de la aplicación pasa
///    a ser únicamente presentación.
class ReglasBiblioteca {
  const ReglasBiblioteca._();

  /// Máximo de libros que un socio puede tener prestados simultáneamente.
  static const int maximoPrestamosActivos = 3;

  /// Sanciones vigentes que hacen falta para que la cuenta quede suspendida.
  ///
  /// La duración de la suspensión la define la administración desde el sistema web, así
  /// que acá no se replica: la aplicación sólo muestra la fecha de fin que le informa
  /// el servidor.
  static const int sancionesParaSuspender = 3;

  /// Motivos por los que el socio no puede pedir prestado el ejemplar.
  ///
  /// Lista vacía significa que la operación está permitida. Espejo de
  /// `PrestamoService::motivosImpedimento()`.
  static List<String> motivosNoPuedePrestar({
    required Socio socio,
    required Ejemplar ejemplar,
    required List<Prestamo> prestamosDelSocio,
    DateTime? momento,
  }) {
    final activos = prestamosDelSocio.where((p) => p.estaActivo).toList();

    return [
      if (!socio.activo) 'El socio está dado de baja.',
      if (socio.suspensionVigente(momento))
        _mensajeSuspension(socio)
      else if (socio.sancionado)
        'El socio está sancionado y no puede realizar préstamos.',
      if (activos.length >= maximoPrestamosActivos)
        'El socio ya tiene $maximoPrestamosActivos libros prestados (límite máximo).',
      if (activos.any((p) => p.estaVencido(momento)))
        'El socio tiene préstamos vencidos sin devolver.',
      if (!ejemplar.estaDisponible)
        'El ejemplar no está disponible (prestado o reservado).',
      if (activos.any((p) => p.idEjemplar == ejemplar.idEjemplar))
        'El socio ya tiene este ejemplar prestado.',
    ];
  }

  /// Motivos por los que el socio no puede reservar el ejemplar.
  ///
  /// Espejo de `ReservaService::motivosImpedimento()`.
  static List<String> motivosNoPuedeReservar({
    required Socio socio,
    required Ejemplar ejemplar,
    required int idLibro,
    required List<Prestamo> prestamosDelSocio,
    required List<ReservaDetallada> reservasDelSocio,
    DateTime? momento,
  }) {
    final activos = prestamosDelSocio.where((p) => p.estaActivo).toList();
    final pendientes = reservasDelSocio
        .where((r) => r.reserva.estaPendiente)
        .toList();

    // Préstamos activos + reservas pendientes + la que se está creando.
    final librosAlRetirar = activos.length + pendientes.length + 1;

    return [
      if (!socio.activo) 'El socio está dado de baja.',
      if (socio.suspensionVigente(momento))
        _mensajeSuspension(socio)
      else if (socio.sancionado)
        'El socio está sancionado y no puede realizar reservas.',
      if (activos.any((p) => p.estaVencido(momento)))
        'El socio tiene préstamos vencidos sin devolver.',
      if (!ejemplar.estaDisponible)
        'El ejemplar no está disponible en este momento.',
      if (librosAlRetirar > maximoPrestamosActivos)
        'Al retirar la reserva se superaría el límite de '
            '$maximoPrestamosActivos libros.',
      if (pendientes.any((r) => r.libro.idLibro == idLibro))
        'El socio ya tiene una reserva pendiente de este libro.',
    ];
  }

  /// Motivo por el que el préstamo no se puede renovar, o `null` si sí se puede.
  ///
  /// Espejo de `Prestamo::motivoNoRenovable()`, más la condición de que el socio no
  /// tenga otros préstamos vencidos, que el backend verifica al registrar la operación.
  static String? motivoNoRenovable({
    required Prestamo prestamo,
    required Socio socio,
    required List<Prestamo> prestamosDelSocio,
    DateTime? momento,
  }) {
    final otrosVencidos = prestamosDelSocio
        .where((p) => p.idPrestamo != prestamo.idPrestamo && p.estaActivo)
        .any((p) => p.estaVencido(momento));

    if (prestamo.renovado) {
      return 'Este préstamo ya fue renovado anteriormente.';
    }
    if (!prestamo.estaActivo) {
      return 'El préstamo no está activo.';
    }
    if (prestamo.estaVencido(momento)) {
      return 'El préstamo está vencido, no se puede renovar.';
    }
    if (socio.suspensionVigente(momento)) {
      return _mensajeSuspension(socio);
    }
    if (socio.sancionado) {
      return 'El socio está sancionado y no puede renovar préstamos.';
    }
    if (otrosVencidos) {
      return 'El socio tiene otros préstamos vencidos sin devolver.';
    }

    return null;
  }

  /// Motivo por el que el socio no puede **pedir** la renovación, o `null` si puede.
  ///
  /// Desde la aplicación la renovación no se aplica sola: queda una solicitud que
  /// resuelve la biblioteca. Además de las condiciones de la renovación en sí, no se
  /// puede pedir dos veces lo mismo mientras haya un pedido sin resolver, ni volver a
  /// pedir lo que la biblioteca ya rechazó.
  static String? motivoNoPuedeSolicitarRenovacion({
    required PrestamoDetallado item,
    required Socio socio,
    required List<Prestamo> prestamosDelSocio,
    DateTime? momento,
  }) {
    if (item.tieneSolicitudPendiente) {
      return 'La renovación de este préstamo ya está pedida y la biblioteca la está '
          'revisando.';
    }

    final motivo = motivoNoRenovable(
      prestamo: item.prestamo,
      socio: socio,
      prestamosDelSocio: prestamosDelSocio,
      momento: momento,
    );
    if (motivo != null) return motivo;

    // Se pide una sola vez por préstamo: un rechazo es definitivo para el socio. El
    // personal todavía puede renovarlo desde el mostrador si algo cambia.
    if (item.solicitud?.fueRechazada ?? false) {
      return 'La biblioteca ya rechazó la renovación de este préstamo. Se pide una '
          'sola vez: para más tiempo, hay que consultar en la biblioteca.';
    }

    return null;
  }

  /// Nueva fecha de vencimiento que tendría el préstamo al renovarse hoy.
  ///
  /// Es orientativa: el plazo lo cuenta el servidor desde que aprueba la solicitud, no
  /// desde que el socio la pide.
  static DateTime vencimientoAlRenovar([DateTime? momento]) =>
      DiasHabiles.calcularFechaVencimiento(momento ?? DateTime.now());

  /// Texto único para la suspensión, con su fecha de fin.
  static String _mensajeSuspension(Socio socio) =>
      'La cuenta está suspendida hasta el '
      '${Fechas.corta(socio.suspendidoHasta!)}.';

  /// Motivo por el que la reserva no se puede cancelar, o `null` si sí se puede.
  static String? motivoNoCancelable(Reserva reserva) {
    if (reserva.estado == EstadoReserva.cancelada) {
      return 'La reserva ya está cancelada.';
    }
    if (reserva.estado == EstadoReserva.ejecutada) {
      return 'La reserva ya fue retirada.';
    }

    return null;
  }
}
