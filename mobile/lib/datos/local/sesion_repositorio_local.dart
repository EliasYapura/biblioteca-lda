import 'dart:async';

import 'package:shared_preferences/shared_preferences.dart';

import '../modelos/usuario.dart';
import '../repositorios/excepciones.dart';
import '../repositorios/sesion_repositorio.dart';
import 'base_local.dart';
import 'demora_simulada.dart';

/// Implementación de acceso y registro sobre la base local (Etapa 2).
///
/// ## Sobre la contraseña de demostración
///
/// El repositorio no contiene ninguna contraseña (RNF-07). La clave de las cuentas
/// sembradas se pasa al ejecutar la aplicación:
///
/// ```
/// flutter run --dart-define=CLAVE_DEMO=laQueQuieras
/// ```
///
/// Si no se define, [hayClaveConfigurada] da `false` y la pantalla de ingreso lo avisa
/// en lugar de aceptar cualquier cosa. Las cuentas que se creen durante la demostración
/// guardan su clave sólo en memoria, mientras la aplicación está abierta.
class SesionRepositorioLocal implements SesionRepositorio {
  /// [claveDemo] sólo se pasa en las pruebas, para poder ejercitar el ingreso con las
  /// cuentas sembradas sin depender de un valor de compilación. En la aplicación se
  /// omite y se usa el que llega por `--dart-define`.
  SesionRepositorioLocal(this._base, this._preferencias, {String? claveDemo})
    : _claveDemo = claveDemo ?? _claveDemoCompilada;

  static const String _claveDemoCompilada = String.fromEnvironment('CLAVE_DEMO');

  /// `true` si se definió `CLAVE_DEMO` al compilar o ejecutar.
  static bool get hayClaveConfigurada => _claveDemoCompilada.isNotEmpty;

  /// Clave de las cuentas sembradas. Vacía si no se definió ninguna.
  final String _claveDemo;

  bool get _hayClave => _claveDemo.isNotEmpty;

  static const String _clavePreferencia = 'sesion_id_usuario';

  final BaseLocal _base;
  final SharedPreferences _preferencias;

  /// Claves de las cuentas creadas durante la ejecución. Sólo en memoria.
  final Map<int, String> _clavesEnMemoria = {};

  final StreamController<Sesion?> _controlador =
      // Sincrónico: quien escucha se entera antes de que termine la operación que
      // cambió la sesión, y así sabe si la cerró el usuario o si venció.
      StreamController<Sesion?>.broadcast(sync: true);

  Sesion? _sesion;

  @override
  Sesion? get sesionActual => _sesion;

  @override
  Stream<Sesion?> get cambios => _controlador.stream;

  @override
  Future<Sesion?> restaurar() async {
    final id = _preferencias.getInt(_clavePreferencia);
    if (id == null) return null;

    final usuario = _base.usuarios.where((u) => u.idUsuario == id).firstOrNull;
    final sesion = _armarSesion(usuario);

    if (sesion == null) {
      await _preferencias.remove(_clavePreferencia);
      return null;
    }

    _publicar(sesion);

    return sesion;
  }

  @override
  Future<Sesion> ingresar({
    required String nombreUsuario,
    required String password,
  }) async {
    await DemoraSimulada.escritura();

    if (!_hayClave && _clavesEnMemoria.isEmpty) {
      throw const CredencialesInvalidasExcepcion(
        'No se definió la clave de demostración. Hay que ejecutar la aplicación con '
        '--dart-define=CLAVE_DEMO=...',
      );
    }

    final usuario = _base.usuarioPorNombre(nombreUsuario.trim());
    final esperada = usuario == null
        ? null
        : _clavesEnMemoria[usuario.idUsuario] ?? (_hayClave ? _claveDemo : null);

    // Mensaje único para usuario inexistente y contraseña incorrecta: no se puede
    // deducir si la cuenta existe.
    if (usuario == null || esperada == null || esperada != password) {
      throw const CredencialesInvalidasExcepcion();
    }
    // Igual que el servidor: una cuenta inactiva se rechaza con el mismo mensaje que
    // una contraseña incorrecta.
    if (!usuario.activo) throw const CredencialesInvalidasExcepcion();

    // Sólo después de validar la contraseña se informa por qué no puede entrar.
    if (!usuario.esSocio) {
      throw const AccesoDenegadoExcepcion(
        'solo_socios',
        'La aplicación es para socios. El personal de la biblioteca trabaja desde el '
            'sistema web.',
      );
    }

    final sesion = _armarSesion(usuario);
    if (sesion == null) {
      throw const AccesoDenegadoExcepcion(
        'cuenta_inhabilitada',
        'La cuenta de socio no está habilitada. Consultar en la biblioteca.',
      );
    }

    await _preferencias.setInt(_clavePreferencia, usuario.idUsuario);
    _publicar(sesion);

    return sesion;
  }

  /// Mismo mensaje que el servidor ante cualquier rechazo del registro.
  static const String mensajeNoHabilitado =
      'No se pudo habilitar el registro con esos datos. Si la cuenta ya existe, '
      'hay que ingresar con ella; si no, consultar en la biblioteca.';

  @override
  Future<void> verificarIdentidad({
    required String dni,
    required String correo,
  }) async {
    await DemoraSimulada.escritura();

    final socio = _base.socioPorDni(dni.trim());
    final habilitado =
        socio != null &&
        socio.activo &&
        socio.correo.trim().toLowerCase() == correo.trim().toLowerCase() &&
        _base.usuarioDeSocio(socio.idSocio) == null;

    // Un único mensaje para todos los casos (no existe, el correo no coincide, está de
    // baja, ya tiene cuenta): de lo contrario la pantalla permitiría averiguar qué DNI
    // están registrados.
    if (!habilitado) throw ReglaNegocioExcepcion.unica(mensajeNoHabilitado);
  }

  @override
  Future<void> registrar({
    required String dni,
    required String correo,
    required String nombreUsuario,
    required String password,
  }) async {
    await verificarIdentidad(dni: dni, correo: correo);

    final socio = _base.socioPorDni(dni.trim())!;
    final nombre = nombreUsuario.trim();

    // Como en el servidor, es un error del campo, no una regla de negocio.
    if (_base.usuarioPorNombre(nombre) != null) {
      throw const ValidacionExcepcion('Los datos enviados no son válidos.', {
        'nombre_usuario': ['Ese nombre de usuario ya está en uso.'],
      });
    }

    final usuario = Usuario(
      idUsuario: _base.nuevoIdUsuario(),
      nombreUsuario: nombre,
      rol: RolUsuario.socio,
      idSocio: socio.idSocio,
      fechaCreacion: DateTime.now(),
    );

    _base.usuarios.add(usuario);
    _clavesEnMemoria[usuario.idUsuario] = password;
  }

  @override
  Future<void> cerrarSesion() => descartar();

  @override
  Future<void> descartar() async {
    _publicar(null);
    await _preferencias.remove(_clavePreferencia);
  }

  Sesion? _armarSesion(Usuario? usuario) {
    if (usuario == null || usuario.idSocio == null) return null;

    final socio = _base.socioPorId(usuario.idSocio!);
    if (socio == null || !socio.activo) return null;

    return Sesion(usuario: usuario, socio: socio);
  }

  void _publicar(Sesion? sesion) {
    _sesion = sesion;
    _controlador.add(sesion);
  }
}
