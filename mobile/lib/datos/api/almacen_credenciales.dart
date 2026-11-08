import 'dart:io';
import 'dart:math';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Dónde se guarda el token de la sesión entre una apertura de la aplicación y otra.
///
/// El enunciado pide guardar las credenciales "mediante un mecanismo apropiado para la
/// plataforma": en el teléfono es [AlmacenCredencialesSeguro], nunca las preferencias
/// en texto plano.
abstract interface class AlmacenCredenciales {
  Future<String?> leerToken();

  Future<void> guardarToken(String token);

  Future<void> borrarToken();

  /// Nombre de este dispositivo para el servidor. Identifica el token, para que
  /// ingresar desde un teléfono no cierre la sesión de otro. Es estable mientras la
  /// aplicación esté instalada.
  Future<String> nombreDispositivo();
}

/// Almacén cifrado del sistema operativo: en Android, con una clave del Keystore.
///
/// Mantiene una copia del token en memoria para no ir al almacén en cada pedido.
class AlmacenCredencialesSeguro implements AlmacenCredenciales {
  AlmacenCredencialesSeguro([FlutterSecureStorage? almacen])
    : _almacen = almacen ?? const FlutterSecureStorage();

  static const String _claveToken = 'token_sesion';
  static const String _claveDispositivo = 'id_dispositivo';

  final FlutterSecureStorage _almacen;

  String? _token;
  bool _tokenLeido = false;

  @override
  Future<String?> leerToken() async {
    if (!_tokenLeido) {
      _token = await _almacen.read(key: _claveToken);
      _tokenLeido = true;
    }

    return _token;
  }

  @override
  Future<void> guardarToken(String token) async {
    await _almacen.write(key: _claveToken, value: token);
    _token = token;
    _tokenLeido = true;
  }

  @override
  Future<void> borrarToken() async {
    _token = null;
    _tokenLeido = true;
    await _almacen.delete(key: _claveToken);
  }

  @override
  Future<String> nombreDispositivo() async {
    var id = await _almacen.read(key: _claveDispositivo);
    if (id == null) {
      id = generarIdDispositivo();
      await _almacen.write(key: _claveDispositivo, value: id);
    }

    return 'App Biblioteca (${Platform.operatingSystem}, $id)';
  }
}

/// Almacén en memoria, para las pruebas: no hay almacén seguro fuera de un dispositivo.
class AlmacenCredencialesEnMemoria implements AlmacenCredenciales {
  AlmacenCredencialesEnMemoria({
    String? tokenInicial,
    this.dispositivo = 'Dispositivo de prueba',
  }) : _token = tokenInicial;

  final String dispositivo;
  String? _token;

  @override
  Future<String?> leerToken() async => _token;

  @override
  Future<void> guardarToken(String token) async => _token = token;

  @override
  Future<void> borrarToken() async => _token = null;

  @override
  Future<String> nombreDispositivo() async => dispositivo;
}

/// Identificador aleatorio de 8 caracteres hexadecimales. No identifica a la persona:
/// sólo distingue una instalación de otra.
String generarIdDispositivo() {
  final azar = Random.secure();

  return List.generate(4, (_) => azar.nextInt(256).toRadixString(16).padLeft(2, '0')).join();
}
