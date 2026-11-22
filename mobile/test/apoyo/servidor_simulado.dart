import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

/// Backend simulado que responde como la API de Laravel (docs/api-contrato.md).
///
/// Las respuestas tienen la misma forma que los recursos del backend, así las pruebas
/// verifican que la aplicación entiende el contrato real. Guarda estado: un token por
/// sesión, préstamos y reservas que cambian con cada operación.
class ServidorSimulado {
  static const String base = 'http://servidor.test/api/v1';

  static const String clave = 'clave-de-prueba';

  /// Segundo socio, sin préstamos ni reservas, para probar el cambio de cuenta.
  static const String otroUsuario = 'jcabrera';

  final pedidos = <http.Request>[];

  String? tokenVigente;
  bool sinRed = false;

  /// Rutas que no responden, como si la red se cortara justo en ese pedido.
  final Set<String> sinRespuestaEn = {};
  bool sancionado = false;

  /// Socio dueño del token vigente: 1 para lramirez, 2 para [otroUsuario].
  int _socioSesion = 1;

  int _tokens = 0;
  int _proximaReserva = 100;
  int _proximaSolicitud = 500;

  /// Ejemplares disponibles por libro.
  final Map<int, List<Map<String, Object?>>> _libres = {
    1: [
      {'id_ejemplar': 11, 'id_libro': 1, 'codigo_ejemplar': 'RED-001', 'estado': 'disponible'},
      {'id_ejemplar': 12, 'id_libro': 1, 'codigo_ejemplar': 'RED-002', 'estado': 'disponible'},
    ],
    2: [],
  };

  final List<Map<String, Object?>> _prestamos = [
    {
      'id_prestamo': 1,
      'id_socio': 1,
      'id_ejemplar': 21,
      'id_reserva': null,
      'tipo': 'normal',
      'fecha_retiro': _fecha(-3),
      'fecha_vencimiento': _fecha(4, hora: 18),
      'fecha_devolucion': null,
      'observacion_devolucion': null,
      'renovado': false,
      'estado': 'activo',
      'vencido': false,
      'dias_retraso': 0,
      'libro': _libroResumen(2),
      'ejemplar': {'id_ejemplar': 21, 'id_libro': 2, 'codigo_ejemplar': 'ALG-001', 'estado': 'prestado'},
      'solicitud_renovacion': null,
    },
  ];

  final List<Map<String, Object?>> _reservas = [];
  final List<Map<String, Object?>> _solicitudes = [];

  /// Deja vencido el préstamo activo del socio: venció hace dos días a las 18:00.
  void vencerPrestamo() {
    _prestamos.first
      ..['fecha_retiro'] = _fecha(-15)
      ..['fecha_vencimiento'] = _fecha(-2, hora: 18)
      ..['vencido'] = true
      ..['dias_retraso'] = 2;
  }

  /// La biblioteca rechazó la renovación del préstamo activo, con [motivo].
  void rechazarRenovacion(String motivo) {
    final solicitud = {
      'id_solicitud': _proximaSolicitud++,
      'id_prestamo': 1,
      'id_socio': 1,
      'fecha_solicitud': _fecha(-1),
      'estado': 'rechazada',
      'fecha_resolucion': _fecha(0),
      'motivo_resolucion': motivo,
    };
    _solicitudes.insert(0, solicitud);
    _prestamos.first['solicitud_renovacion'] = solicitud;
  }

  late final http.Client cliente = MockClient(_responder);

  Future<http.Response> _responder(http.Request pedido) async {
    if (sinRed) throw const SocketException('Network is unreachable');

    final ruta = pedido.url.path.replaceFirst('/api/v1/', '');
    if (sinRespuestaEn.contains(ruta)) throw const SocketException('Connection reset');
    pedidos.add(pedido);

    final parametros = pedido.url.queryParameters;
    final cuerpo = pedido.body.isEmpty
        ? const <String, dynamic>{}
        : jsonDecode(pedido.body) as Map<String, dynamic>;
    final metodo = pedido.method;

    // --- Públicos ---------------------------------------------------------------
    if (metodo == 'POST' && ruta == 'sesiones') {
      if (cuerpo['password'] != clave) {
        return _error(401, 'credenciales_invalidas', 'Usuario o contraseña incorrectos, o usuario inactivo.');
      }
      _socioSesion = cuerpo['nombre_usuario'] == otroUsuario ? 2 : 1;
      tokenVigente = '${++_tokens}|token';
      return _json(201, {
        'data': {
          'token': tokenVigente,
          'tipo': 'Bearer',
          'vence_el': _fecha(7),
          ..._cuenta(),
          'permisos': ['circulacion.consultar', 'cuenta.propia'],
        },
      });
    }
    if (metodo == 'GET' && ruta == 'catalogo/libros') {
      final libros = [_libroPublico(1), _libroPublico(2)];
      return _json(200, {
        'data': libros,
        'links': {'first': null, 'last': null, 'prev': null, 'next': null},
        'meta': {'current_page': 1, 'last_page': 1, 'per_page': 20, 'total': libros.length},
        'criterios': {'novedad_dias': 30},
      });
    }
    if (metodo == 'GET' && RegExp(r'^catalogo/libros/\d+$').hasMatch(ruta)) {
      final id = int.parse(ruta.split('/').last);
      if (!_libres.containsKey(id)) return _error(404, 'no_encontrado', 'El recurso solicitado no existe.');
      return _json(200, {'data': {..._libroPublico(id), 'descripcion': 'Descripción completa del libro $id.'}});
    }
    if (metodo == 'GET' && ruta == 'catalogo/disciplinas') return _json(200, {'data': ['Informática']});
    if (metodo == 'GET' && ruta == 'catalogo/editoriales') return _json(200, {'data': ['Pearson']});

    // --- Protegidos ---------------------------------------------------------------
    final autorizado = tokenVigente != null && pedido.headers['Authorization'] == 'Bearer $tokenVigente';
    if (!autorizado) return _error(401, 'no_autenticado', 'La sesión venció o no es válida.');

    if (metodo == 'GET' && ruta == 'cuenta') return _json(200, {'data': _cuenta()});
    if (metodo == 'DELETE' && ruta == 'sesiones/actual') {
      tokenVigente = null;
      return http.Response('', 204);
    }

    if (metodo == 'GET' && RegExp(r'^catalogo/libros/\d+/circulacion$').hasMatch(ruta)) {
      final id = int.parse(ruta.split('/')[2]);
      return _json(200, {'data': {..._circulacion(id), 'ejemplares': _libres[id]}});
    }
    if (metodo == 'GET' && ruta == 'catalogo/circulacion') {
      final ids = (parametros['libros'] ?? '').split(',').map(int.parse);
      return _json(200, {
        'data': {for (final id in ids) if (_libres.containsKey(id)) '$id': _circulacion(id)},
      });
    }

    if (metodo == 'GET' && ruta == 'prestamos') {
      final historial = parametros['estado'] == 'devueltos';
      return _pagina(_prestamos.where((p) => p['id_socio'] == _socioSesion && (p['estado'] == 'devuelto') == historial).toList());
    }
    if (metodo == 'POST' && RegExp(r'^prestamos/\d+/solicitudes-renovacion$').hasMatch(ruta)) {
      final id = int.parse(ruta.split('/')[1]);
      final prestamo = _prestamos.where((p) => p['id_prestamo'] == id).firstOrNull;
      if (prestamo == null) return _error(404, 'no_encontrado', 'El recurso solicitado no existe.');
      if (sancionado) {
        return _regla('El socio está sancionado y no puede renovar préstamos.');
      }
      if (_solicitudes.any((s) => s['id_prestamo'] == id && s['estado'] == 'rechazada')) {
        return _regla('La biblioteca ya rechazó la renovación de este préstamo.');
      }
      final solicitud = {
        'id_solicitud': _proximaSolicitud++,
        'id_prestamo': id,
        'id_socio': _socioSesion,
        'fecha_solicitud': _fecha(0),
        'estado': 'pendiente',
        'fecha_resolucion': null,
        'motivo_resolucion': null,
      };
      _solicitudes.insert(0, solicitud);
      prestamo['solicitud_renovacion'] = solicitud;
      return _json(201, {'data': solicitud});
    }
    if (metodo == 'GET' && ruta == 'solicitudes-renovacion') return _pagina(_solicitudes.where((s) => s['id_socio'] == _socioSesion).toList());

    if (metodo == 'GET' && ruta == 'reservas') {
      final historial = parametros['estado'] == 'finalizadas';
      return _pagina(_reservas.where((r) => r['id_socio'] == _socioSesion && (r['estado'] != 'pendiente') == historial).toList());
    }
    if (metodo == 'POST' && ruta == 'reservas') {
      final idEjemplar = cuerpo['id_ejemplar'] as int;
      final entrada = _libres.entries
          .where((e) => e.value.any((x) => x['id_ejemplar'] == idEjemplar))
          .firstOrNull;
      if (entrada == null) {
        return _regla('El ejemplar no está disponible en el rango de fechas seleccionado.');
      }
      if (_reservas.any((r) => r['estado'] == 'pendiente' && (r['libro'] as Map)['id_libro'] == entrada.key)) {
        return _regla('El socio ya tiene una reserva pendiente de este libro.');
      }
      final ejemplar = entrada.value.firstWhere((x) => x['id_ejemplar'] == idEjemplar);
      entrada.value.remove(ejemplar);
      final reserva = {
        'id_reserva': _proximaReserva++,
        'id_socio': _socioSesion,
        'id_ejemplar': idEjemplar,
        'fecha_inicio': cuerpo['fecha_inicio'],
        'fecha_fin': cuerpo['fecha_inicio'],
        'estado': 'pendiente',
        'vencida': false,
        'fecha_retiro': null,
        'fecha_cancelacion': null,
        'motivo_cancelacion': null,
        'fecha_creacion': _fecha(0),
        'libro': _libroResumen(entrada.key),
        'ejemplar': {...ejemplar, 'estado': 'reservado'},
      };
      _reservas.add(reserva);
      return _json(201, {'data': reserva});
    }
    if (metodo == 'POST' && RegExp(r'^reservas/\d+/cancelacion$').hasMatch(ruta)) {
      final id = int.parse(ruta.split('/')[1]);
      final reserva = _reservas.where((r) => r['id_reserva'] == id).firstOrNull;
      if (reserva == null) return _error(404, 'no_encontrado', 'El recurso solicitado no existe.');
      reserva['estado'] = 'cancelada';
      reserva['fecha_cancelacion'] = _fecha(0);
      reserva['motivo_cancelacion'] = cuerpo['motivo'] ?? 'Cancelada por el socio desde la aplicación.';
      return _json(200, {'data': reserva});
    }

    return _error(404, 'no_encontrado', 'El recurso solicitado no existe.');
  }

  /// Pedidos hechos a una ruta, sin el prefijo de la API.
  Iterable<http.Request> pedidosA(String metodo, String ruta) => pedidos.where(
    (p) => p.method == metodo && p.url.path == '/api/v1/$ruta',
  );

  Map<String, Object?> _circulacion(int id) {
    final libres = _libres[id]!.length;
    return {
          'id_libro': id,
          'total_ejemplares': id == 1 ? 2 : 1,
          'ejemplares_disponibles': libres,
          'proxima_devolucion': libres == 0 ? _fecha(4, hora: 18) : null,
    };
  }

  Map<String, Object?> _libroPublico(int id) => {
    ..._libroResumen(id),
    'descripcion_breve': 'Reseña breve del libro $id.',
    'portada_url': null,
    'es_novedad': id == 1,
    'destacado': id == 2,
    'disponible': _libres[id]!.isNotEmpty,
  };

  static Map<String, Object?> _libroResumen(int id) => {
    'id_libro': id,
    'titulo': id == 1 ? 'Redes de Computadoras' : 'Estructuras de Datos y Algoritmos',
    'autor': id == 1 ? 'Andrew S. Tanenbaum' : 'Alfred Aho et al.',
    'isbn': id == 1 ? '978-607-32-0815-4' : '978-847-82-9045-1',
    'edicion': '1ra Edición',
    'editorial': 'Pearson',
    'disciplina': 'Informática',
    'fecha_alta': _fecha(id == 1 ? -5 : -90),
  };

  Map<String, Object?> _cuenta() {
    final esOtro = _socioSesion == 2;

    return {
      'usuario': {
        'id_usuario': esOtro ? 8 : 7,
        'nombre_usuario': esOtro ? otroUsuario : 'lramirez',
        'rol': 'socio',
        'id_socio': _socioSesion,
        'fecha_creacion': _fecha(-200),
      },
      'socio': {
        'id_socio': _socioSesion,
        'apellido': esOtro ? 'Cabrera' : 'Ramírez',
        'nombres': esOtro ? 'Julieta' : 'Lucía Belén',
        'dni': esOtro ? '42333444' : '41222333',
        'domicilio': 'Calle Falsa 123',
        'localidad': 'Caleta Olivia',
        'provincia': 'Santa Cruz',
        'telefono': '297 000 0000',
        'correo': esOtro ? 'julieta.cabrera@ejemplo.test' : 'lucia.ramirez@ejemplo.test',
        'tipo': 'alumno',
        'carreras_o_materias': 'Ingeniería en Sistemas',
        'fecha_alta': _fecha(-400),
        'estado_cuenta': {
          'sancionado': sancionado,
          'sanciones_acumuladas': sancionado ? 1 : 0,
          'sanciones_vigentes': sancionado ? 1 : 0,
          'sanciones_para_suspender': 3,
          'suspendido_hasta': null,
          'dias_de_suspension_restantes': 0,
        },
      },
    };
  }

  static http.Response _pagina(List<Object> datos) => _json(200, {
    'data': datos,
    'links': {'first': null, 'last': null, 'prev': null, 'next': null},
    'meta': {'current_page': 1, 'last_page': 1, 'per_page': 50, 'total': datos.length},
  });

  static http.Response _regla(String motivo) =>
      _json(409, {'mensaje': motivo, 'codigo': 'regla_negocio', 'motivos': [motivo]});

  static http.Response _error(int estado, String codigo, String mensaje) =>
      _json(estado, {'mensaje': mensaje, 'codigo': codigo});

  static http.Response _json(int estado, Object cuerpo) => http.Response.bytes(
    utf8.encode(jsonEncode(cuerpo)),
    estado,
    headers: {'content-type': 'application/json'},
  );

  /// Fecha ISO 8601 relativa a hoy, como las manda el backend: hora de la biblioteca
  /// con el desfase de Argentina.
  static String _fecha(int dias, {int hora = 10}) {
    final hoy = DateTime.now();
    final fecha = DateTime(hoy.year, hoy.month, hoy.day + dias, hora);
    return '${fecha.toIso8601String()}-03:00';
  }
}
