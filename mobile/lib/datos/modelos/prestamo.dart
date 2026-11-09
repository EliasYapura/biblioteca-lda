import '../../core/reglas/dias_habiles.dart';
import 'ejemplar.dart';
import 'json.dart';
import 'libro.dart';
import 'solicitud_renovacion.dart';

/// Estado de un préstamo. Espejo del enum `prestamos.estado` del backend.
enum EstadoPrestamo {
  activo('activo', 'Activo'),
  devuelto('devuelto', 'Devuelto'),
  vencido('vencido', 'Vencido');

  const EstadoPrestamo(this.valor, this.etiqueta);

  final String valor;
  final String etiqueta;

  static EstadoPrestamo desde(String valor) =>
      EstadoPrestamo.values.firstWhere((e) => e.valor == valor);
}

/// Tipo de préstamo. Espejo del enum `prestamos.tipo` del backend.
enum TipoPrestamo {
  normal('normal', 'A domicilio'),
  sala('sala', 'En sala');

  const TipoPrestamo(this.valor, this.etiqueta);

  final String valor;
  final String etiqueta;

  static TipoPrestamo desde(String valor) =>
      TipoPrestamo.values.firstWhere((t) => t.valor == valor);
}

/// Préstamo de un ejemplar a un socio. Espejo de la tabla `prestamos`.
class Prestamo {
  const Prestamo({
    required this.idPrestamo,
    required this.idSocio,
    required this.idEjemplar,
    required this.tipo,
    required this.fechaRetiro,
    required this.fechaVencimiento,
    required this.estado,
    this.fechaDevolucion,
    this.observacionDevolucion,
    this.renovado = false,
    this.idReserva,
  });

  /// Desde `PrestamoResource` del backend.
  factory Prestamo.desdeJson(Map<String, dynamic> json) => Prestamo(
    idPrestamo: json['id_prestamo'] as int,
    idSocio: json['id_socio'] as int,
    idEjemplar: json['id_ejemplar'] as int,
    tipo: TipoPrestamo.desde(json['tipo'] as String),
    fechaRetiro: fechaDesdeJson(json['fecha_retiro']) ?? DateTime(1970),
    fechaVencimiento: fechaDesdeJson(json['fecha_vencimiento']) ?? DateTime(1970),
    estado: EstadoPrestamo.desde(json['estado'] as String),
    fechaDevolucion: fechaDesdeJson(json['fecha_devolucion']),
    observacionDevolucion: json['observacion_devolucion'] as String?,
    renovado: json['renovado'] as bool? ?? false,
    idReserva: json['id_reserva'] as int?,
  );

  final int idPrestamo;
  final int idSocio;
  final int idEjemplar;
  final TipoPrestamo tipo;
  final DateTime fechaRetiro;
  final DateTime fechaVencimiento;
  final DateTime? fechaDevolucion;
  final String? observacionDevolucion;
  final bool renovado;
  final EstadoPrestamo estado;

  /// Reserva que originó el préstamo, si el socio lo retiró a partir de una reserva.
  final int? idReserva;

  bool get estaDevuelto => fechaDevolucion != null;

  bool get estaActivo => !estaDevuelto && estado != EstadoPrestamo.devuelto;

  /// Días corridos de retraso respecto del vencimiento. 0 si no hay retraso.
  int diasRetraso([DateTime? momento]) =>
      DiasHabiles.diasRetraso(fechaVencimiento, momento);

  /// `true` si el préstamo sigue activo y ya pasó su vencimiento.
  bool estaVencido([DateTime? momento]) =>
      estaActivo && DiasHabiles.estaVencido(fechaVencimiento, momento);

  Prestamo copiarCon({
    DateTime? fechaVencimiento,
    bool? renovado,
    EstadoPrestamo? estado,
  }) => Prestamo(
    idPrestamo: idPrestamo,
    idSocio: idSocio,
    idEjemplar: idEjemplar,
    tipo: tipo,
    fechaRetiro: fechaRetiro,
    fechaVencimiento: fechaVencimiento ?? this.fechaVencimiento,
    fechaDevolucion: fechaDevolucion,
    observacionDevolucion: observacionDevolucion,
    renovado: renovado ?? this.renovado,
    estado: estado ?? this.estado,
    idReserva: idReserva,
  );
}

/// Un préstamo con el libro y el ejemplar ya resueltos, para no consultarlos desde la
/// interfaz.
class PrestamoDetallado {
  const PrestamoDetallado({
    required this.prestamo,
    required this.ejemplar,
    required this.libro,
    this.solicitud,
  });

  /// Desde `PrestamoResource`, que trae el libro, el ejemplar y la última solicitud.
  factory PrestamoDetallado.desdeJson(Map<String, dynamic> json) =>
      PrestamoDetallado(
        prestamo: Prestamo.desdeJson(json),
        ejemplar: Ejemplar.desdeJson(json['ejemplar'] as Map<String, dynamic>),
        libro: Libro.desdeJson(json['libro'] as Map<String, dynamic>),
        solicitud: switch (json['solicitud_renovacion']) {
          final Map<String, dynamic> solicitud => SolicitudRenovacion.desdeJson(solicitud),
          _ => null,
        },
      );

  final Prestamo prestamo;
  final Ejemplar ejemplar;
  final Libro libro;

  /// Última solicitud de renovación del préstamo, si el socio pidió alguna.
  final SolicitudRenovacion? solicitud;

  /// Hay un pedido esperando que la biblioteca lo resuelva.
  bool get tieneSolicitudPendiente => solicitud?.estaPendiente ?? false;
}
