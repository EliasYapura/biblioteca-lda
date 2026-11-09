import 'json.dart';

/// Estado de una solicitud de renovación. Espejo del enum
/// `solicitudes_renovacion.estado` del backend.
enum EstadoSolicitud {
  pendiente('pendiente', 'Pendiente'),
  aprobada('aprobada', 'Aprobada'),
  rechazada('rechazada', 'Rechazada');

  const EstadoSolicitud(this.valor, this.etiqueta);

  final String valor;
  final String etiqueta;

  static EstadoSolicitud desde(String valor) =>
      EstadoSolicitud.values.firstWhere((e) => e.valor == valor);
}

/// Pedido de renovación hecho por el socio. Espejo de la tabla
/// `solicitudes_renovacion`.
///
/// Desde la aplicación la renovación dejó de ser automática: el socio pide y la
/// biblioteca resuelve. Hasta que no se apruebe, el préstamo no cambia.
class SolicitudRenovacion {
  const SolicitudRenovacion({
    required this.idSolicitud,
    required this.idPrestamo,
    required this.idSocio,
    required this.fechaSolicitud,
    required this.estado,
    this.fechaResolucion,
    this.motivoResolucion,
  });

  /// Desde `SolicitudRenovacionResource` del backend.
  factory SolicitudRenovacion.desdeJson(Map<String, dynamic> json) =>
      SolicitudRenovacion(
        idSolicitud: json['id_solicitud'] as int,
        idPrestamo: json['id_prestamo'] as int,
        idSocio: json['id_socio'] as int,
        fechaSolicitud: fechaDesdeJson(json['fecha_solicitud']) ?? DateTime(1970),
        estado: EstadoSolicitud.desde(json['estado'] as String),
        fechaResolucion: fechaDesdeJson(json['fecha_resolucion']),
        motivoResolucion: json['motivo_resolucion'] as String?,
      );

  final int idSolicitud;
  final int idPrestamo;
  final int idSocio;
  final DateTime fechaSolicitud;
  final EstadoSolicitud estado;

  /// Cuándo la resolvió la biblioteca. `null` mientras está pendiente.
  final DateTime? fechaResolucion;

  /// Lo que respondió la biblioteca. Obligatorio al rechazar.
  final String? motivoResolucion;

  bool get estaPendiente => estado == EstadoSolicitud.pendiente;

  bool get fueRechazada => estado == EstadoSolicitud.rechazada;

  SolicitudRenovacion copiarCon({
    EstadoSolicitud? estado,
    DateTime? fechaResolucion,
    String? motivoResolucion,
  }) => SolicitudRenovacion(
    idSolicitud: idSolicitud,
    idPrestamo: idPrestamo,
    idSocio: idSocio,
    fechaSolicitud: fechaSolicitud,
    estado: estado ?? this.estado,
    fechaResolucion: fechaResolucion ?? this.fechaResolucion,
    motivoResolucion: motivoResolucion ?? this.motivoResolucion,
  );
}
