import 'dart:convert';
import 'dart:io';

import 'package:biblioteca_movil/datos/api/almacen_credenciales.dart';
import 'package:biblioteca_movil/datos/api/catalogo_repositorio_api.dart';
import 'package:biblioteca_movil/datos/api/cliente_api.dart';
import 'package:biblioteca_movil/datos/api/sesion_repositorio_api.dart';
import 'package:biblioteca_movil/datos/proveedores.dart';
import 'package:biblioteca_movil/datos/repositorios/excepciones.dart';
import 'package:biblioteca_movil/datos/repositorios/sesion_repositorio.dart';
import 'package:biblioteca_movil/funcionalidades/acceso/estado/sesion_estado.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:intl/date_symbol_data_local.dart';

/// Sesión sobre la API (docs/api-contrato.md, sección 4): el token se guarda en el
/// almacén, viaja en cada pedido, se revoca al salir y, si el servidor lo rechaza, la
/// sesión se cierra sola con un aviso.
void main() {
  setUpAll(() => initializeDateFormatting('es_AR'));

  late _ServidorSimulado servidor;
  late AlmacenCredencialesEnMemoria almacen;

  setUp(() {
    servidor = _ServidorSimulado();
    almacen = AlmacenCredencialesEnMemoria(dispositivo: 'Pixel de prueba');
  });

  SesionRepositorioApi repositorio() => SesionRepositorioApi(
    ClienteApi(
      base: _ServidorSimulado.base,
      cliente: servidor.cliente,
      token: almacen.leerToken,
    ),
    almacen,
  );

  group('ingreso', () {
    test('envía las credenciales, el cliente y el dispositivo, y guarda el token', () async {
      final sesion = await repositorio().ingresar(nombreUsuario: ' lramirez ', password: 'clave');

      expect(servidor.ultimo.method, 'POST');
      expect(servidor.ultimo.url.path, '/api/v1/sesiones');
      expect(jsonDecode(servidor.ultimo.body), {
        'nombre_usuario': 'lramirez',
        'password': 'clave',
        'cliente': 'app',
        'dispositivo': 'Pixel de prueba',
      });
      expect(await almacen.leerToken(), servidor.tokenVigente);
      expect(sesion.usuario.nombreUsuario, 'lramirez');
      expect(sesion.socio.apellido, 'Ramírez');
    });

    test('lee el estado de la cuenta que informa el servidor', () async {
      servidor.suspendidoHasta = '2026-12-01T10:00:00-03:00';

      final sesion = await repositorio().ingresar(nombreUsuario: 'lramirez', password: 'clave');

      expect(sesion.socio.sancionado, isTrue);
      expect(sesion.socio.sancionesAcumuladas, 3);
      expect(sesion.socio.suspendidoHasta, DateTime(2026, 12, 1, 10));
    });

    test('con credenciales inválidas no guarda nada', () async {
      await expectLater(
        repositorio().ingresar(nombreUsuario: 'lramirez', password: 'otra'),
        throwsA(isA<CredencialesInvalidasExcepcion>()),
      );

      expect(await almacen.leerToken(), isNull);
    });

    test('al personal se le cierra en el acto la sesión que abrió la API', () async {
      await expectLater(
        repositorio().ingresar(nombreUsuario: 'admin', password: 'clave'),
        throwsA(isA<AccesoDenegadoExcepcion>().having((e) => e.codigo, 'codigo', 'solo_socios')),
      );

      expect(await almacen.leerToken(), isNull);
      // El token se revocó en el servidor, no sólo en el teléfono.
      expect(servidor.pedidos.last.method, 'DELETE');
      expect(servidor.pedidos.last.url.path, '/api/v1/sesiones/actual');
      expect(servidor.tokenVigente, isNull);
    });
  });

  group('restaurar al abrir la aplicación', () {
    test('sin token guardado no consulta al servidor', () async {
      expect(await repositorio().restaurar(), isNull);
      expect(servidor.pedidos, isEmpty);
    });

    test('con un token válido recupera la sesión con los datos al día', () async {
      await repositorio().ingresar(nombreUsuario: 'lramirez', password: 'clave');
      servidor.suspendidoHasta = '2026-12-01T10:00:00-03:00';

      final sesion = await repositorio().restaurar();

      expect(servidor.ultimo.url.path, '/api/v1/cuenta');
      expect(servidor.ultimo.headers['Authorization'], 'Bearer ${servidor.tokenVigente}');
      expect(sesion, isNotNull);
      expect(sesion!.socio.suspendidoHasta, isNotNull);
    });

    test('con un token vencido lo borra y arranca sin sesión', () async {
      await repositorio().ingresar(nombreUsuario: 'lramirez', password: 'clave');
      servidor.revocarTokens();

      expect(await repositorio().restaurar(), isNull);
      expect(await almacen.leerToken(), isNull);
    });

    test('sin conexión avisa que no pudo verificarla y conserva el token', () async {
      await repositorio().ingresar(nombreUsuario: 'lramirez', password: 'clave');
      final token = await almacen.leerToken();
      servidor.sinRed = true;

      // No es lo mismo que no tener sesión: hay una, pero no se sabe si sigue valiendo.
      await expectLater(repositorio().restaurar(), throwsA(isA<SinConexionExcepcion>()));
      expect(await almacen.leerToken(), token, reason: 'Con red, se recupera sin volver a ingresar.');

      servidor.sinRed = false;
      expect(await repositorio().restaurar(), isNotNull);
    });
  });

  group('cierre de sesión', () {
    test('revoca el token en el servidor y lo borra del teléfono', () async {
      final repo = repositorio();
      await repo.ingresar(nombreUsuario: 'lramirez', password: 'clave');
      final token = servidor.tokenVigente;

      await repo.cerrarSesion();

      expect(servidor.ultimo.method, 'DELETE');
      expect(servidor.ultimo.url.path, '/api/v1/sesiones/actual');
      expect(servidor.ultimo.headers['Authorization'], 'Bearer $token');
      expect(servidor.tokenVigente, isNull);
      expect(await almacen.leerToken(), isNull);
      expect(repo.sesionActual, isNull);
    });

    test('sin conexión se cierra igual en el teléfono', () async {
      final repo = repositorio();
      await repo.ingresar(nombreUsuario: 'lramirez', password: 'clave');
      servidor.sinRed = true;

      await repo.cerrarSesion();

      expect(await almacen.leerToken(), isNull);
      expect(repo.sesionActual, isNull);
    });
  });

  group('registro', () {
    test('verifica con DNI y correo', () async {
      await repositorio().verificarIdentidad(dni: ' 29888777 ', correo: ' martin.quiroga@ejemplo.test ');

      expect(servidor.ultimo.url.path, '/api/v1/registro/verificacion');
      expect(jsonDecode(servidor.ultimo.body), {
        'dni': '29888777',
        'correo': 'martin.quiroga@ejemplo.test',
      });
    });

    test('un rechazo de la verificación es una regla de negocio', () async {
      await expectLater(
        repositorio().verificarIdentidad(dni: '29888777', correo: 'otra@ejemplo.test'),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    });

    test('el registro envía la confirmación de la contraseña y no abre sesión', () async {
      final repo = repositorio();

      await repo.registrar(
        dni: '29888777',
        correo: 'martin.quiroga@ejemplo.test',
        nombreUsuario: 'mquiroga',
        password: 'clave-nueva',
      );

      expect(jsonDecode(servidor.ultimo.body), {
        'dni': '29888777',
        'correo': 'martin.quiroga@ejemplo.test',
        'nombre_usuario': 'mquiroga',
        'password': 'clave-nueva',
        'password_confirmation': 'clave-nueva',
      });
      expect(repo.sesionActual, isNull);
      expect(await almacen.leerToken(), isNull);
    });

    test('un nombre de usuario en uso llega como error del campo', () async {
      await expectLater(
        repositorio().registrar(
          dni: '29888777',
          correo: 'martin.quiroga@ejemplo.test',
          nombreUsuario: 'lramirez',
          password: 'clave-nueva',
        ),
        throwsA(isA<ValidacionExcepcion>().having((e) => e.de('nombre_usuario'), 'campo', contains('en uso'))),
      );
    });
  });

  group('sesión vencida en cualquier pantalla', () {
    /// Contenedor con el cableado real de proveedores.dart: sólo se reemplazan la
    /// conexión HTTP, el almacén y se eligen las implementaciones de la API.
    ProviderContainer contenedor() {
      final c = ProviderContainer(
        overrides: [
          clienteHttpProvider.overrideWithValue(servidor.cliente),
          almacenCredencialesProvider.overrideWithValue(almacen),
          sesionRepositorioProvider.overrideWith(
            (ref) => SesionRepositorioApi(
              ref.watch(clienteApiProvider),
              ref.watch(almacenCredencialesProvider),
            ),
          ),
          circulacionRepositorioProvider.overrideWith(
            (ref) => CirculacionRepositorioApi(ref.watch(clienteApiProvider)),
          ),
        ],
      );
      addTearDown(c.dispose);
      c.listen(sesionProvider, (_, _) {});

      return c;
    }

    test('si el servidor rechaza el token, la sesión se cierra con un aviso', () async {
      final c = contenedor();
      await c.read(sesionProvider.notifier).ingresar(nombreUsuario: 'lramirez', password: 'clave');
      expect(c.read(sesionProvider), isNotNull);

      // Por ejemplo, cambió la contraseña desde el sistema web.
      servidor.revocarTokens();

      await expectLater(
        c.read(circulacionRepositorioProvider).deLibro(1),
        throwsA(isA<SesionVencidaExcepcion>()),
      );

      expect(c.read(sesionProvider), isNull);
      expect(c.read(avisoSesionProvider), contains('venció'));
      expect(await almacen.leerToken(), isNull);
    });

    test('cerrar la sesión a pedido no deja aviso de vencimiento', () async {
      final c = contenedor();
      await c.read(sesionProvider.notifier).ingresar(nombreUsuario: 'lramirez', password: 'clave');

      await c.read(sesionProvider.notifier).cerrar();

      expect(c.read(sesionProvider), isNull);
      expect(c.read(avisoSesionProvider), isNull);
    });

    test('un 401 sin sesión, como el de una clave equivocada, no deja aviso', () async {
      final c = contenedor();

      await expectLater(
        c.read(sesionProvider.notifier).ingresar(nombreUsuario: 'lramirez', password: 'otra'),
        throwsA(isA<CredencialesInvalidasExcepcion>()),
      );

      expect(c.read(avisoSesionProvider), isNull);
    });

    test('volver a ingresar borra el aviso', () async {
      final c = contenedor();
      await c.read(sesionProvider.notifier).ingresar(nombreUsuario: 'lramirez', password: 'clave');
      servidor.revocarTokens();
      await expectLater(c.read(circulacionRepositorioProvider).deLibro(1), throwsA(anything));
      expect(c.read(avisoSesionProvider), isNotNull);

      await c.read(sesionProvider.notifier).ingresar(nombreUsuario: 'lramirez', password: 'clave');

      expect(c.read(sesionProvider), isA<Sesion>());
      expect(c.read(avisoSesionProvider), isNull);
    });
  });
}

/// Imita el backend: emite un token al ingresar, lo exige en los endpoints protegidos,
/// lo revoca al salir y puede quedarse sin red.
class _ServidorSimulado {
  static const String base = 'http://servidor.test/api/v1';

  final pedidos = <http.Request>[];
  String? tokenVigente;
  String? suspendidoHasta;
  bool sinRed = false;
  int _emitidos = 0;

  http.Request get ultimo => pedidos.last;

  void revocarTokens() => tokenVigente = null;

  late final http.Client cliente = MockClient((pedido) async {
    if (sinRed) throw const SocketException('Network is unreachable');
    pedidos.add(pedido);

    final ruta = pedido.url.path.replaceFirst('/api/v1/', '');
    final cuerpo = pedido.body.isEmpty ? const <String, dynamic>{} : jsonDecode(pedido.body) as Map<String, dynamic>;
    final autorizado = tokenVigente != null && pedido.headers['Authorization'] == 'Bearer $tokenVigente';

    switch ((pedido.method, ruta)) {
      case ('POST', 'sesiones'):
        if (cuerpo['password'] != 'clave') {
          return _json(401, {'mensaje': 'Usuario o contraseña incorrectos, o usuario inactivo.', 'codigo': 'credenciales_invalidas'});
        }
        tokenVigente = '${++_emitidos}|token-de-prueba';
        // Como el servidor real: el personal también recibe un token, pero sin el
        // permiso de cuenta propia.
        if (cuerpo['nombre_usuario'] == 'admin') {
          return _json(201, {
            'data': {
              'token': tokenVigente,
              'tipo': 'Bearer',
              'vence_el': '2026-11-15T10:00:00-03:00',
              'usuario': {..._usuario(), 'nombre_usuario': 'admin', 'rol': 'administrador', 'id_socio': null},
              'socio': null,
              'permisos': ['circulacion.consultar', 'socios.gestionar', 'usuarios.gestionar'],
            },
          });
        }
        return _json(201, {
          'data': {
            'token': tokenVigente,
            'tipo': 'Bearer',
            'vence_el': '2026-11-15T10:00:00-03:00',
            ..._cuenta(),
            'permisos': ['circulacion.consultar', 'cuenta.propia'],
          },
        });

      case ('POST', 'registro/verificacion'):
        if (cuerpo['correo'] != 'martin.quiroga@ejemplo.test') {
          return _json(409, {
            'mensaje': 'No se pudo habilitar el registro con esos datos.',
            'codigo': 'regla_negocio',
            'motivos': ['No se pudo habilitar el registro con esos datos.'],
          });
        }
        return _json(200, {'data': {'habilitado': true}});

      case ('POST', 'registro'):
        if (cuerpo['nombre_usuario'] == 'lramirez') {
          return _json(422, {
            'mensaje': 'Los datos enviados no son válidos.',
            'codigo': 'validacion',
            'errores': {'nombre_usuario': ['Ese nombre de usuario ya está en uso.']},
          });
        }
        return _json(201, {'data': _usuario()});
    }

    // Todo lo demás es protegido.
    if (!autorizado) {
      return _json(401, {'mensaje': 'La sesión venció o no es válida.', 'codigo': 'no_autenticado'});
    }

    return switch ((pedido.method, ruta)) {
      ('GET', 'cuenta') => _json(200, {'data': _cuenta()}),
      ('DELETE', 'sesiones/actual') => () {
        tokenVigente = null;
        return http.Response('', 204);
      }(),
      _ => _json(404, {'mensaje': 'El recurso solicitado no existe.', 'codigo': 'no_encontrado'}),
    };
  });

  Map<String, Object?> _usuario() => {
    'id_usuario': 7,
    'nombre_usuario': 'lramirez',
    'rol': 'socio',
    'id_socio': 1,
    'fecha_creacion': '2026-03-01T09:00:00-03:00',
  };

  Map<String, Object?> _cuenta() => {
    'usuario': _usuario(),
    'socio': {
      'id_socio': 1,
      'apellido': 'Ramírez',
      'nombres': 'Lucía Belén',
      'dni': '41222333',
      'domicilio': 'Calle Falsa 123',
      'localidad': 'Caleta Olivia',
      'provincia': 'Santa Cruz',
      'telefono': '297 000 0000',
      'correo': 'lucia.ramirez@ejemplo.test',
      'tipo': 'alumno',
      'carreras_o_materias': 'Ingeniería en Sistemas',
      'fecha_alta': '2025-03-01T09:00:00-03:00',
      'estado_cuenta': {
        'sancionado': suspendidoHasta != null,
        'sanciones_acumuladas': suspendidoHasta != null ? 3 : 0,
        'sanciones_vigentes': suspendidoHasta != null ? 3 : 0,
        'sanciones_para_suspender': 3,
        'suspendido_hasta': suspendidoHasta,
        'dias_de_suspension_restantes': suspendidoHasta != null ? 18 : 0,
      },
    },
  };

  static http.Response _json(int estado, Object cuerpo) =>
      http.Response.bytes(utf8.encode(jsonEncode(cuerpo)), estado, headers: {'content-type': 'application/json'});
}
