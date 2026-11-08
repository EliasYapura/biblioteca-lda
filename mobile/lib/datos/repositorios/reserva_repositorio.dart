import '../modelos/reserva.dart';

/// Contrato de acceso a las reservas del socio que tiene la sesión abierta.
abstract interface class ReservaRepositorio {
  /// Reservas pendientes de retiro, por fecha de fin de plazo.
  Future<List<ReservaDetallada>> pendientes();

  /// Reservas ya retiradas o canceladas, de la más reciente a la más antigua.
  Future<List<ReservaDetallada>> historial();

  /// Crea una reserva sobre un ejemplar disponible (RF-07).
  ///
  /// [fechaRetiro] es el día en que el socio se compromete a pasar a buscarlo y, igual
  /// que en el portal web, no puede ser hoy: como mínimo es mañana. La fecha de fin la
  /// calcula la implementación en 7 días hábiles desde el retiro.
  ///
  /// Lanza [ReglaNegocioExcepcion] con los motivos si el socio está sancionado, tiene
  /// préstamos vencidos, superaría el límite de libros, o ya tiene una reserva
  /// pendiente del mismo libro.
  Future<ReservaDetallada> crear({
    required int idEjemplar,
    required DateTime fechaRetiro,
  });

  /// Cancela una reserva propia, registrando el motivo (RF-09).
  Future<void> cancelar(int idReserva, String motivo);
}
