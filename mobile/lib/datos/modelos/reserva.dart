import 'ejemplar.dart';
import 'json.dart';
import 'libro.dart';

/// Estado de una reserva. Espejo del enum `reservas.estado` del backend.
enum EstadoReserva {
  pendiente('pendiente', 'Pendiente de retiro'),
  ejecutada('ejecutada', 'Retirada'),
  cancelada('cancelada', 'Cancelada');

  const EstadoReserva(this.valor, this.etiqueta);

  final String valor;
  final String etiqueta;

  static EstadoReserva desde(String valor) =>
      EstadoReserva.values.firstWhere((e) => e.valor == valor);
}

/// Reserva de un ejemplar por parte de un socio. Espejo de la tabla `reservas`.
///
/// `fechaInicio` es la fecha en la que el socio se compromete a pasar a retirar el
/// ejemplar; si no lo retira, la reserva puede cancelarse. `fechaFin` es la fecha en la
/// que vencería el préstamo si lo retira, calculada como 7 días hábiles desde
/// `fechaInicio` (ver `ReservaService::ejecutar()` del backend).
class Reserva {
  const Reserva({
    required this.idReserva,
    required this.idSocio,
    required this.idEjemplar,
    required this.fechaInicio,
    required this.fechaFin,
    required this.estado,
    required this.fechaCreacion,
    this.fechaRetiro,
    this.fechaCancelacion,
    this.motivoCancelacion,
  });

  /// Desde `ReservaResource` del backend. Las fechas de inicio y fin llegan sin hora.
  factory Reserva.desdeJson(Map<String, dynamic> json) => Reserva(
    idReserva: json['id_reserva'] as int,
    idSocio: json['id_socio'] as int,
    idEjemplar: json['id_ejemplar'] as int,
    fechaInicio: fechaDesdeJson(json['fecha_inicio']) ?? DateTime(1970),
    fechaFin: fechaDesdeJson(json['fecha_fin']) ?? DateTime(1970),
    estado: EstadoReserva.desde(json['estado'] as String),
    fechaCreacion: fechaDesdeJson(json['fecha_creacion']) ?? DateTime(1970),
    fechaRetiro: fechaDesdeJson(json['fecha_retiro']),
    fechaCancelacion: fechaDesdeJson(json['fecha_cancelacion']),
    motivoCancelacion: json['motivo_cancelacion'] as String?,
  );

  final int idReserva;
  final int idSocio;
  final int idEjemplar;
  final DateTime fechaInicio;
  final DateTime fechaFin;
  final DateTime? fechaRetiro;
  final DateTime? fechaCancelacion;
  final String? motivoCancelacion;
  final EstadoReserva estado;
  final DateTime fechaCreacion;

  bool get estaPendiente => estado == EstadoReserva.pendiente;

  /// Días corridos que restan para retirar el ejemplar (RF-10). Se cuentan contra
  /// [fechaInicio], que es la fecha de retiro comprometida. Negativo si ya pasó.
  int diasParaRetirar([DateTime? momento]) {
    final hoy = momento ?? DateTime.now();

    return DateTime(fechaInicio.year, fechaInicio.month, fechaInicio.day)
        .difference(DateTime(hoy.year, hoy.month, hoy.day))
        .inDays;
  }

  /// Fecha en que vencería el préstamo si retira el ejemplar en término.
  DateTime get vencimientoSiRetira => fechaFin;

  /// `true` si la reserva sigue pendiente y el plazo de retiro ya pasó.
  bool plazoVencido([DateTime? momento]) =>
      estaPendiente && diasParaRetirar(momento) < 0;

  Reserva copiarCon({
    EstadoReserva? estado,
    DateTime? fechaCancelacion,
    String? motivoCancelacion,
  }) => Reserva(
    idReserva: idReserva,
    idSocio: idSocio,
    idEjemplar: idEjemplar,
    fechaInicio: fechaInicio,
    fechaFin: fechaFin,
    fechaRetiro: fechaRetiro,
    fechaCancelacion: fechaCancelacion ?? this.fechaCancelacion,
    motivoCancelacion: motivoCancelacion ?? this.motivoCancelacion,
    estado: estado ?? this.estado,
    fechaCreacion: fechaCreacion,
  );
}

/// Una reserva con el libro y el ejemplar ya resueltos.
class ReservaDetallada {
  const ReservaDetallada({
    required this.reserva,
    required this.ejemplar,
    required this.libro,
  });

  factory ReservaDetallada.desdeJson(Map<String, dynamic> json) => ReservaDetallada(
    reserva: Reserva.desdeJson(json),
    ejemplar: Ejemplar.desdeJson(json['ejemplar'] as Map<String, dynamic>),
    libro: Libro.desdeJson(json['libro'] as Map<String, dynamic>),
  );

  final Reserva reserva;
  final Ejemplar ejemplar;
  final Libro libro;
}
