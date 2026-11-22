import 'dart:convert';
import 'dart:io';

import 'package:biblioteca_movil/datos/api/cliente_api.dart';
import 'package:biblioteca_movil/datos/repositorios/excepciones.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

/// Cliente de la API: encabezados, token y traducción de cada error del contrato
/// (docs/api-contrato.md, sección 2) a la excepción que ven las pantallas.
void main() {
  const base = 'http://servidor.test/api/v1';

  /// Cliente contra un servidor simulado que responde siempre lo mismo.
  ClienteApi clienteQueResponde(
    int estado,
    Object? cuerpo, {
    Map<String, String> encabezados = const {},
    void Function(http.Request pedido)? alRecibir,
    String? token,
  }) => ClienteApi(
    base: base,
    token: token == null ? null : () => token,
    cliente: MockClient((pedido) async {
      alRecibir?.call(pedido);

      return http.Response.bytes(
        cuerpo == null
            ? const []
            : utf8.encode(cuerpo is String ? cuerpo : jsonEncode(cuerpo)),
        estado,
        headers: {'content-type': 'application/json', ...encabezados},
      );
    }),
  );

  group('pedido', () {
    test('arma la dirección con la base, la ruta y los parámetros', () async {
      late Uri recibida;
      final api = clienteQueResponde(200, {'data': []}, alRecibir: (p) => recibida = p.url);

      await api.get('catalogo/libros', parametros: {'q': 'redes', 'page': '2'});

      expect(recibida.toString(), '$base/catalogo/libros?q=redes&page=2');
    });

    test('pide JSON y, sin sesión, no envía token', () async {
      late http.Request recibido;
      final api = clienteQueResponde(200, {'data': []}, alRecibir: (p) => recibido = p);

      await api.get('catalogo/libros');

      expect(recibido.headers['Accept'], 'application/json');
      expect(recibido.headers.containsKey('Authorization'), isFalse);
    });

    test('con sesión envía el token como Bearer', () async {
      late http.Request recibido;
      final api = clienteQueResponde(
        200,
        {'data': {}},
        token: 'abc123',
        alRecibir: (p) => recibido = p,
      );

      await api.get('cuenta');

      expect(recibido.headers['Authorization'], 'Bearer abc123');
    });

    test('el cuerpo viaja como JSON', () async {
      late http.Request recibido;
      final api = clienteQueResponde(201, {'data': {}}, alRecibir: (p) => recibido = p);

      await api.post('reservas', cuerpo: {'id_ejemplar': 14, 'fecha_inicio': '2026-11-20'});

      expect(recibido.method, 'POST');
      expect(recibido.headers['Content-Type'], startsWith('application/json'));
      expect(jsonDecode(recibido.body), {'id_ejemplar': 14, 'fecha_inicio': '2026-11-20'});
    });

    test('decodifica los acentos de la respuesta', () async {
      final api = clienteQueResponde(200, {'data': 'Programación y Diseño'});

      expect((await api.get('x'))['data'], 'Programación y Diseño');
    });

    test('una respuesta sin cuerpo es un éxito', () async {
      final api = clienteQueResponde(204, null);

      await expectLater(api.delete('sesiones/actual'), completes);
    });
  });

  group('errores del contrato', () {
    Future<Object> errorDe(
      int estado,
      Object? cuerpo, {
      Map<String, String> encabezados = const {},
    }) async {
      try {
        await clienteQueResponde(estado, cuerpo, encabezados: encabezados).get('x');
      } catch (e) {
        return e;
      }
      fail('Se esperaba una excepción para el estado $estado.');
    }

    test('401 credenciales_invalidas es un error del formulario de ingreso', () async {
      final error = await errorDe(401, {
        'mensaje': 'Usuario o contraseña incorrectos, o usuario inactivo.',
        'codigo': 'credenciales_invalidas',
      });

      expect(error, isA<CredencialesInvalidasExcepcion>());
      expect(mensajeDeError(error), contains('Usuario o contraseña'));
    });

    test('cualquier otro 401 es una sesión vencida', () async {
      final error = await errorDe(401, {'mensaje': '…', 'codigo': 'no_autenticado'});

      expect(error, isA<SesionVencidaExcepcion>());
    });

    test('403 conserva el código para distinguir al personal', () async {
      final error = await errorDe(403, {
        'mensaje': 'La aplicación es para socios.',
        'codigo': 'solo_socios',
      });

      expect(error, isA<AccesoDenegadoExcepcion>());
      expect((error as AccesoDenegadoExcepcion).codigo, 'solo_socios');
    });

    test('404 es un recurso inexistente', () async {
      expect(
        await errorDe(404, {'mensaje': 'El recurso solicitado no existe.', 'codigo': 'no_encontrado'}),
        isA<NoEncontradoExcepcion>(),
      );
    });

    test('409 trae todos los motivos de la regla de negocio', () async {
      final error = await errorDe(409, {
        'mensaje': 'El socio ya tiene 3 libros prestados (límite máximo).',
        'codigo': 'regla_negocio',
        'motivos': ['El socio ya tiene 3 libros prestados (límite máximo).', 'El socio tiene préstamos vencidos sin devolver.'],
      });

      expect(error, isA<ReglaNegocioExcepcion>());
      expect((error as ReglaNegocioExcepcion).motivos, hasLength(2));
    });

    test('422 trae los errores de cada campo', () async {
      final error = await errorDe(422, {
        'mensaje': 'Los datos enviados no son válidos.',
        'codigo': 'validacion',
        'errores': {
          'dni': ['El DNI debe tener 8 dígitos, sin puntos.'],
        },
      });

      expect(error, isA<ValidacionExcepcion>());
      expect((error as ValidacionExcepcion).de('dni'), 'El DNI debe tener 8 dígitos, sin puntos.');
      expect(error.de('correo'), isNull);
    });

    test('429 informa cuánto esperar', () async {
      final error = await errorDe(
        429,
        {'mensaje': 'Demasiados intentos.', 'codigo': 'demasiados_intentos'},
        encabezados: {'retry-after': '42'},
      );

      expect(error, isA<DemasiadosIntentosExcepcion>());
      expect((error as DemasiadosIntentosExcepcion).reintentarEn, const Duration(seconds: 42));
    });

    test('500 es un error del servidor, sin detalles', () async {
      expect(
        await errorDe(500, {'mensaje': 'Ocurrió un error en el servidor.', 'codigo': 'error_servidor'}),
        isA<ErrorServidorExcepcion>(),
      );
    });

    test('una página HTML de error de un proxy no rompe la aplicación', () async {
      expect(await errorDe(502, '<html><body>Bad Gateway</body></html>'), isA<ErrorServidorExcepcion>());
    });

    test('un éxito que no es JSON se informa como error del servidor', () async {
      expect(await errorDe(200, '<html>login</html>'), isA<ErrorServidorExcepcion>());
    });
  });

  group('sin conexión', () {
    Future<Object> errorConCliente(http.Client cliente, {Duration? tiempoMaximo}) async {
      final api = ClienteApi(
        base: base,
        cliente: cliente,
        tiempoMaximo: tiempoMaximo ?? const Duration(seconds: 15),
      );
      try {
        await api.get('catalogo/libros');
      } catch (e) {
        return e;
      }
      fail('Se esperaba una excepción.');
    }

    test('sin red se informa como falta de conexión', () async {
      final error = await errorConCliente(
        MockClient((_) => throw const SocketException('Network is unreachable')),
      );

      expect(error, isA<SinConexionExcepcion>());
    });

    test('un servidor apagado se informa como falta de conexión', () async {
      final error = await errorConCliente(
        MockClient((_) => throw http.ClientException('Connection refused')),
      );

      expect(error, isA<SinConexionExcepcion>());
    });

    test('un servidor que no responde a tiempo se informa como falta de conexión', () async {
      final error = await errorConCliente(
        MockClient((_) async {
          await Future<void>.delayed(const Duration(milliseconds: 200));
          return http.Response('{}', 200);
        }),
        tiempoMaximo: const Duration(milliseconds: 20),
      );

      expect(error, isA<SinConexionExcepcion>());
      expect(mensajeDeError(error), contains('tardando'));
    });
  });

  test('un error desconocido no muestra su texto técnico', () {
    expect(
      mensajeDeError(StateError('Bad state: null check operator')),
      'Ocurrió un error inesperado. Intentar nuevamente.',
    );
  });
}
