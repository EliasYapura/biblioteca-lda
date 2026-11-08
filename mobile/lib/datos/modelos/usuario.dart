import 'json.dart';

/// Rol de un usuario. Espejo del enum `usuarios.rol` del backend.
///
/// La aplicación móvil es exclusiva del rol [socio]; los otros dos existen en el modelo
/// porque el esquema los contempla, pero no pueden ingresar a la aplicación.
enum RolUsuario {
  administrador('administrador', 'Administrador'),
  operador('operador', 'Operador'),
  socio('socio', 'Socio');

  const RolUsuario(this.valor, this.etiqueta);

  final String valor;
  final String etiqueta;

  static RolUsuario desde(String valor) =>
      RolUsuario.values.firstWhere((r) => r.valor == valor);
}

/// Cuenta de acceso. Espejo de la tabla `usuarios`.
///
/// El modelo no incluye la contraseña ni su hash: la aplicación nunca la guarda ni la
/// transporta más allá del momento de autenticar (RNF-05).
class Usuario {
  const Usuario({
    required this.idUsuario,
    required this.nombreUsuario,
    required this.rol,
    required this.fechaCreacion,
    this.idSocio,
    this.activo = true,
  });

  /// Desde `UsuarioResource` del backend.
  factory Usuario.desdeJson(Map<String, dynamic> json) => Usuario(
    idUsuario: json['id_usuario'] as int,
    nombreUsuario: json['nombre_usuario'] as String,
    rol: RolUsuario.desde(json['rol'] as String),
    idSocio: json['id_socio'] as int?,
    fechaCreacion: fechaDesdeJson(json['fecha_creacion']) ?? DateTime(1970),
  );

  final int idUsuario;
  final String nombreUsuario;
  final RolUsuario rol;

  /// Socio vinculado. Solo lo tienen las cuentas con rol [RolUsuario.socio].
  final int? idSocio;

  final bool activo;
  final DateTime fechaCreacion;

  bool get esSocio => rol == RolUsuario.socio;
}
