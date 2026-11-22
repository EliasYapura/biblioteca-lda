import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../repositorios/excepciones.dart';

/// Dirección base de la API, configurable al compilar:
///
///     flutter run --dart-define=API_URL=https://biblioteca.ejemplo/api/v1
///
/// Por defecto apunta al servidor de desarrollo visto desde el emulador de Android,
/// donde `10.0.2.2` es la computadora que lo ejecuta.
const String direccionApiPorDefecto = 'http://10.0.2.2:8000/api/v1';

const String direccionApi = String.fromEnvironment(
  'API_URL',
  defaultValue: direccionApiPorDefecto,
);

/// Devuelve el token de la sesión actual, o `null` si no hay sesión.
typedef ObtenerToken = FutureOr<String?> Function();

/// Cliente de la API del backend Laravel.
///
/// Concentra todo lo que tiene que ver con HTTP: la dirección, los encabezados, el token,
/// el tiempo de espera y la traducción de las respuestas de error a las excepciones de
/// la capa de datos. Los repositorios piden y reciben JSON; las pantallas no saben que
/// existe.
class ClienteApi {
  ClienteApi({
    String base = direccionApi,
    http.Client? cliente,
    this.token,
    this.alVencerSesion,
    this.tiempoMaximo = const Duration(seconds: 15),
  }) : _base = Uri.parse(base.endsWith('/') ? base : '$base/'),
       _http = cliente ?? http.Client();

  final Uri _base;
  final http.Client _http;
  /// Token de la sesión, si el cliente es para endpoints protegidos.
  final ObtenerToken? token;

  /// Se llama cuando el servidor rechaza con 401 un token que se envió: venció o lo
  /// revocaron. Es el único lugar donde se detecta, así ninguna pantalla tiene que
  /// verificarlo por su cuenta.
  final void Function()? alVencerSesion;

  /// Si el servidor no responde en este plazo, se informa como falta de conexión.
  final Duration tiempoMaximo;

  /// Dirección completa de una ruta relativa a la base, con sus parámetros.
  Uri direccion(String ruta, [Map<String, String>? parametros]) {
    final relativa = ruta.startsWith('/') ? ruta.substring(1) : ruta;
    final uri = _base.resolve(relativa);

    return parametros == null || parametros.isEmpty
        ? uri
        : uri.replace(queryParameters: parametros);
  }

  Future<Map<String, dynamic>> get(
    String ruta, {
    Map<String, String>? parametros,
  }) async =>
      (await _enviar('GET', direccion(ruta, parametros))) ?? const {};

  Future<Map<String, dynamic>> post(String ruta, {Object? cuerpo}) async =>
      (await _enviar('POST', direccion(ruta), cuerpo: cuerpo)) ?? const {};

  Future<void> delete(String ruta) => _enviar('DELETE', direccion(ruta));

  Future<Map<String, dynamic>?> _enviar(
    String metodo,
    Uri uri, {
    Object? cuerpo,
  }) async {
    final pedido = http.Request(metodo, uri)
      ..headers['Accept'] = 'application/json';

    final valor = await token?.call();
    if (valor != null) pedido.headers['Authorization'] = 'Bearer $valor';

    if (cuerpo != null) {
      pedido.headers['Content-Type'] = 'application/json';
      pedido.body = jsonEncode(cuerpo);
    }

    final http.Response respuesta;
    try {
      respuesta = await http.Response.fromStream(
        await _http.send(pedido).timeout(tiempoMaximo),
      ).timeout(tiempoMaximo);
    } on TimeoutException {
      throw const SinConexionExcepcion(
        'La biblioteca está tardando demasiado en responder. Intentar de nuevo.',
      );
    } on SocketException {
      throw const SinConexionExcepcion();
    } on http.ClientException {
      throw const SinConexionExcepcion();
    } on HandshakeException {
      throw const SinConexionExcepcion(
        'No se pudo establecer una conexión segura con la biblioteca.',
      );
    }

    if (respuesta.statusCode == 204) return null;

    final cuerpoJson = _decodificar(respuesta);

    if (respuesta.statusCode >= 200 && respuesta.statusCode < 300) {
      return cuerpoJson ?? const {};
    }

    final error = _error(respuesta, cuerpoJson ?? const {});

    if (error is SesionVencidaExcepcion && valor != null) alVencerSesion?.call();

    throw error;
  }

  /// `null` si el cuerpo está vacío. Un cuerpo que no es un objeto JSON no es una
  /// respuesta del contrato: puede ser la página de error de un proxy.
  Map<String, dynamic>? _decodificar(http.Response respuesta) {
    if (respuesta.body.isEmpty) return null;

    try {
      final valor = jsonDecode(utf8.decode(respuesta.bodyBytes));
      if (valor is Map<String, dynamic>) return valor;
    } on FormatException {
      // Se trata abajo como respuesta inválida.
    }

    if (respuesta.statusCode >= 200 && respuesta.statusCode < 300) {
      throw const ErrorServidorExcepcion(
        'La respuesta de la biblioteca no tiene el formato esperado.',
      );
    }

    return null;
  }

  /// Traduce el error del contrato (`{ mensaje, codigo, ... }`) a una excepción.
  Exception _error(http.Response respuesta, Map<String, dynamic> json) {
    final codigo = json['codigo'] as String? ?? '';
    final mensaje = json['mensaje'] as String?;

    return switch (respuesta.statusCode) {
      401 when codigo == 'credenciales_invalidas' => CredencialesInvalidasExcepcion(
        mensaje ?? 'Usuario o contraseña incorrectos.',
      ),
      401 => const SesionVencidaExcepcion(),
      403 => AccesoDenegadoExcepcion(
        codigo.isEmpty ? 'prohibido' : codigo,
        mensaje ?? 'La cuenta no tiene permiso para realizar esta operación.',
      ),
      404 => NoEncontradoExcepcion(mensaje ?? 'El recurso solicitado no existe.'),
      409 => ReglaNegocioExcepcion(_lista(json['motivos'], mensaje)),
      422 => ValidacionExcepcion(
        mensaje ?? 'Los datos enviados no son válidos.',
        _errores(json['errores']),
      ),
      429 => DemasiadosIntentosExcepcion(
        mensaje ?? 'Demasiados intentos. Esperar un momento y volver a probar.',
        reintentarEn: switch (int.tryParse(respuesta.headers['retry-after'] ?? '')) {
          final segundos? => Duration(seconds: segundos),
          null => null,
        },
      ),
      _ => const ErrorServidorExcepcion(),
    };
  }

  static List<String> _lista(Object? valor, String? alternativa) {
    final lista = valor is List ? valor.whereType<String>().toList() : <String>[];
    if (lista.isNotEmpty) return lista;

    return [alternativa ?? 'La operación no está permitida.'];
  }

  static Map<String, List<String>> _errores(Object? valor) {
    if (valor is! Map) return const {};

    return {
      for (final MapEntry(:key, :value) in valor.entries)
        if (key is String && value is List) key: value.whereType<String>().toList(),
    };
  }

  void cerrar() => _http.close();
}
