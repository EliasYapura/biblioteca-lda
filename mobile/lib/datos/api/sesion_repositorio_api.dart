import 'dart:async';

import '../modelos/socio.dart';
import '../modelos/usuario.dart';
import '../repositorios/excepciones.dart';
import '../repositorios/sesion_repositorio.dart';
import 'almacen_credenciales.dart';
import 'cliente_api.dart';

/// Permiso que la API da a los socios con la ficha activa (docs/api-contrato.md, 3). Sin
/// él no hay nada que la aplicación pueda mostrar.
const String permisoCuentaPropia = 'cuenta.propia';

/// Acceso y registro sobre la API, con un token de Sanctum por dispositivo.
///
/// El token se guarda en el [AlmacenCredenciales] y el [ClienteApi] lo toma de ahí en
/// cada pedido. Endpoints: docs/api-contrato.md, sección 4.
class SesionRepositorioApi implements SesionRepositorio {
  SesionRepositorioApi(this._api, this._almacen);

  final ClienteApi _api;
  final AlmacenCredenciales _almacen;

  final StreamController<Sesion?> _controlador =
      // Sincrónico: quien escucha se entera antes de que termine la operación que
      // cambió la sesión, y así sabe si la cerró el usuario o si venció.
      StreamController<Sesion?>.broadcast(sync: true);

  Sesion? _sesion;

  @override
  Sesion? get sesionActual => _sesion;

  @override
  Stream<Sesion?> get cambios => _controlador.stream;

  /// Con un token guardado, pide la cuenta al servidor: es la forma de saber si el
  /// token sigue valiendo y, de paso, trae los datos al día (una sanción nueva, el fin
  /// de una suspensión).
  ///
  /// Sin conexión, o con el servidor caído, no se puede saber: se propaga el error y
  /// **se conserva el token**, para recuperar la sesión cuando vuelva la red sin tener
  /// que ingresar de nuevo.
  @override
  Future<Sesion?> restaurar() async {
    if (await _almacen.leerToken() == null) return null;

    try {
      final json = await _api.get('cuenta');
      final sesion = _desdeJson(json['data'] as Map<String, dynamic>);
      _publicar(sesion);

      return sesion;
    } on SesionVencidaExcepcion {
      await _almacen.borrarToken();
    } on AccesoDenegadoExcepcion {
      // La cuenta o la ficha se dieron de baja después de ingresar.
      await _almacen.borrarToken();
    }

    return null;
  }

  @override
  Future<Sesion> ingresar({
    required String nombreUsuario,
    required String password,
  }) async {
    final json = await _api.post(
      'sesiones',
      cuerpo: {
        'nombre_usuario': nombreUsuario.trim(),
        'password': password,
        'cliente': 'app',
        'dispositivo': await _almacen.nombreDispositivo(),
      },
    );

    final datos = json['data'] as Map<String, dynamic>;
    await _almacen.guardarToken(datos['token'] as String);

    // La API acepta las cuentas del personal, pero la aplicación es para socios: sin el
    // permiso de cuenta propia, se cierra en el acto la sesión recién abierta.
    final permisos = (datos['permisos'] as List<dynamic>? ?? const []).cast<String>();
    if (!permisos.contains(permisoCuentaPropia)) {
      await _cerrarEnElServidor();
      await _almacen.borrarToken();
      throw AccesoDenegadoExcepcion.soloSocios;
    }

    final sesion = _desdeJson(datos);
    _publicar(sesion);

    return sesion;
  }

  @override
  Future<void> verificarIdentidad({
    required String dni,
    required String correo,
  }) async {
    await _api.post(
      'registro/verificacion',
      cuerpo: {'dni': dni.trim(), 'correo': correo.trim()},
    );
  }

  @override
  Future<void> registrar({
    required String dni,
    required String correo,
    required String nombreUsuario,
    required String password,
  }) async {
    await _api.post(
      'registro',
      cuerpo: {
        'dni': dni.trim(),
        'correo': correo.trim(),
        'nombre_usuario': nombreUsuario.trim(),
        'password': password,
        // La pantalla ya verificó que las dos coincidan.
        'password_confirmation': password,
      },
    );
  }

  @override
  Future<void> cerrarSesion() async {
    await _cerrarEnElServidor();
    await descartar();
  }

  /// Revoca en el servidor el token guardado. Si no se puede, el token queda vivo hasta
  /// que venza, pero se borra igual del teléfono: nadie puede usarlo desde acá.
  Future<void> _cerrarEnElServidor() async {
    try {
      await _api.delete('sesiones/actual');
    } on SinConexionExcepcion {
      // Sin red no hay cómo avisar.
    } on SesionVencidaExcepcion {
      // Ya no valía.
    } on ErrorServidorExcepcion {
      // Igual se cierra en el teléfono.
    }
  }

  /// Publica primero y borra después: así quien escucha se entera antes de que la
  /// pantalla que hizo el pedido reciba el error, y no llega a mostrar datos de una
  /// sesión que ya terminó.
  @override
  Future<void> descartar() async {
    _publicar(null);
    await _almacen.borrarToken();
  }

  static Sesion _desdeJson(Map<String, dynamic> datos) => Sesion(
    usuario: Usuario.desdeJson(datos['usuario'] as Map<String, dynamic>),
    socio: Socio.desdeJson(datos['socio'] as Map<String, dynamic>),
  );

  void _publicar(Sesion? sesion) {
    _sesion = sesion;
    _controlador.add(sesion);
  }
}
