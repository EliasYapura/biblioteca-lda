import 'json.dart';

/// Tipo de socio. Espejo del enum `socios.tipo` del backend.
enum TipoSocio {
  alumno('alumno', 'Alumno'),
  profesor('profesor', 'Profesor');

  const TipoSocio(this.valor, this.etiqueta);

  /// Valor tal como se almacena en la base.
  final String valor;

  /// Texto para mostrar en pantalla.
  final String etiqueta;

  static TipoSocio desde(String valor) =>
      TipoSocio.values.firstWhere((t) => t.valor == valor);
}

/// Socio de la biblioteca. Espejo de la tabla `socios`.
class Socio {
  const Socio({
    required this.idSocio,
    required this.apellido,
    required this.nombres,
    required this.dni,
    required this.domicilio,
    required this.localidad,
    required this.provincia,
    required this.telefono,
    required this.correo,
    required this.tipo,
    required this.fechaAlta,
    this.carrerasOMaterias,
    this.activo = true,
    this.sancionado = false,
    this.sancionesAcumuladas = 0,
    this.suspendidoHasta,
  });

  /// Desde `SocioResource` del backend.
  ///
  /// Toma las sanciones **vigentes**, no las guardadas: si una suspensión ya se cumplió
  /// y el servidor todavía no la saldó, para la aplicación ya no cuentan.
  factory Socio.desdeJson(Map<String, dynamic> json) {
    final estado = json['estado_cuenta'] as Map<String, dynamic>? ?? const {};

    return Socio(
      idSocio: json['id_socio'] as int,
      apellido: json['apellido'] as String,
      nombres: json['nombres'] as String,
      dni: json['dni'] as String,
      domicilio: json['domicilio'] as String,
      localidad: json['localidad'] as String,
      provincia: json['provincia'] as String,
      telefono: json['telefono'] as String,
      correo: json['correo'] as String,
      tipo: TipoSocio.desde(json['tipo'] as String),
      carrerasOMaterias: json['carreras_o_materias'] as String?,
      fechaAlta: fechaDesdeJson(json['fecha_alta']) ?? DateTime(1970),
      sancionado: estado['sancionado'] as bool? ?? false,
      sancionesAcumuladas: estado['sanciones_vigentes'] as int? ?? 0,
      suspendidoHasta: fechaDesdeJson(estado['suspendido_hasta']),
    );
  }

  final int idSocio;
  final String apellido;
  final String nombres;
  final String dni;
  final String domicilio;
  final String localidad;
  final String provincia;
  final String telefono;
  final String correo;
  final TipoSocio tipo;
  final String? carrerasOMaterias;
  final bool activo;

  /// Tiene al menos una sanción vigente sin levantar.
  final bool sancionado;

  /// Sanciones que lleva acumuladas sin levantar. Al llegar al tope, la cuenta queda
  /// suspendida y el contador vuelve a cero una vez cumplido el plazo.
  final int sancionesAcumuladas;

  /// Fin de la suspensión. `null` cuando la cuenta no está suspendida.
  final DateTime? suspendidoHasta;

  final DateTime fechaAlta;

  /// `true` si la cuenta está suspendida en este momento.
  bool suspensionVigente([DateTime? momento]) =>
      suspendidoHasta != null &&
      suspendidoHasta!.isAfter(momento ?? DateTime.now());

  /// Sanciones que cuentan hoy. Cero si la suspensión ya se cumplió, porque cumplirla
  /// salda el contador.
  int sancionesVigentes([DateTime? momento]) {
    if (suspendidoHasta != null && !suspensionVigente(momento)) return 0;

    return sancionesAcumuladas;
  }

  /// Días corridos que faltan para que termine la suspensión. 0 si no está suspendido.
  int diasDeSuspensionRestantes([DateTime? momento]) {
    if (!suspensionVigente(momento)) return 0;

    final hoy = momento ?? DateTime.now();
    final fin = suspendidoHasta!;

    return DateTime(fin.year, fin.month, fin.day)
        .difference(DateTime(hoy.year, hoy.month, hoy.day))
        .inDays;
  }

  String get nombreCompleto => '$apellido, $nombres';

  /// Iniciales para el avatar del perfil.
  String get iniciales {
    final a = apellido.isNotEmpty ? apellido[0] : '';
    final n = nombres.isNotEmpty ? nombres[0] : '';

    return '$n$a'.toUpperCase();
  }

  Socio copiarCon({
    bool? sancionado,
    bool? activo,
    int? sancionesAcumuladas,
    DateTime? suspendidoHasta,
    bool limpiarSuspension = false,
  }) => Socio(
    idSocio: idSocio,
    apellido: apellido,
    nombres: nombres,
    dni: dni,
    domicilio: domicilio,
    localidad: localidad,
    provincia: provincia,
    telefono: telefono,
    correo: correo,
    tipo: tipo,
    carrerasOMaterias: carrerasOMaterias,
    activo: activo ?? this.activo,
    sancionado: sancionado ?? this.sancionado,
    sancionesAcumuladas: sancionesAcumuladas ?? this.sancionesAcumuladas,
    suspendidoHasta: limpiarSuspension
        ? null
        : (suspendidoHasta ?? this.suspendidoHasta),
    fechaAlta: fechaAlta,
  );
}
