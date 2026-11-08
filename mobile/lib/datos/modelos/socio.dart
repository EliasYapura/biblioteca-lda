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
  });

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
  final bool sancionado;
  final DateTime fechaAlta;

  String get nombreCompleto => '$apellido, $nombres';

  /// Iniciales para el avatar del perfil.
  String get iniciales {
    final a = apellido.isNotEmpty ? apellido[0] : '';
    final n = nombres.isNotEmpty ? nombres[0] : '';

    return '$n$a'.toUpperCase();
  }

  Socio copiarCon({bool? sancionado, bool? activo}) => Socio(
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
    fechaAlta: fechaAlta,
  );
}
