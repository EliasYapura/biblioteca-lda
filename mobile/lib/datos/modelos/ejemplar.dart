/// Estado de un ejemplar. Espejo del enum `ejemplares.estado` del backend.
enum EstadoEjemplar {
  disponible('disponible', 'Disponible'),
  prestado('prestado', 'Prestado'),
  reservado('reservado', 'Reservado'),
  enSala('en_sala', 'En sala'),
  baja('baja', 'De baja');

  const EstadoEjemplar(this.valor, this.etiqueta);

  final String valor;
  final String etiqueta;

  static EstadoEjemplar desde(String valor) =>
      EstadoEjemplar.values.firstWhere((e) => e.valor == valor);
}

/// Copia física de un libro. Espejo de la tabla `ejemplares`.
class Ejemplar {
  const Ejemplar({
    required this.idEjemplar,
    required this.idLibro,
    required this.codigoEjemplar,
    required this.estado,
    this.fechaAlta,
    this.observacion,
    this.activo = true,
  });

  /// Desde `EjemplarResumenResource` del backend.
  factory Ejemplar.desdeJson(Map<String, dynamic> json) => Ejemplar(
    idEjemplar: json['id_ejemplar'] as int,
    idLibro: json['id_libro'] as int,
    codigoEjemplar: json['codigo_ejemplar'] as String,
    estado: EstadoEjemplar.desde(json['estado'] as String),
  );

  final int idEjemplar;
  final int idLibro;
  final String codigoEjemplar;
  final String? observacion;
  final EstadoEjemplar estado;
  final bool activo;

  /// `null` cuando el ejemplar viene de la API, que no lo informa.
  final DateTime? fechaAlta;

  bool get estaDisponible => activo && estado == EstadoEjemplar.disponible;

  Ejemplar copiarCon({EstadoEjemplar? estado}) => Ejemplar(
    idEjemplar: idEjemplar,
    idLibro: idLibro,
    codigoEjemplar: codigoEjemplar,
    observacion: observacion,
    estado: estado ?? this.estado,
    activo: activo,
    fechaAlta: fechaAlta,
  );
}
