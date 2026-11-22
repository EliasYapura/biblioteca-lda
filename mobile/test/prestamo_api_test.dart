import 'dart:convert';

import 'package:biblioteca_movil/datos/api/cliente_api.dart';
import 'package:biblioteca_movil/datos/api/prestamo_repositorio_api.dart';
import 'package:biblioteca_movil/datos/modelos/ejemplar.dart';
import 'package:biblioteca_movil/datos/modelos/prestamo.dart';
import 'package:biblioteca_movil/datos/modelos/reserva.dart';
import 'package:biblioteca_movil/datos/modelos/solicitud_renovacion.dart';
import 'package:biblioteca_movil/datos/repositorios/excepciones.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

/// Préstamos, solicitudes y reservas sobre la API, contra respuestas con la forma de
/// PrestamoResource, SolicitudRenovacionResource y ReservaResource del backend.
void main() {
  final pedidos = <http.Request>[];

  ClienteApi cliente(Object Function(http.Request pedido) responder, {int estado = 200}) {
    pedidos.clear();

    return ClienteApi(
      base: 'http://servidor.test/api/v1',
      cliente: MockClient((pedido) async {
        pedidos.add(pedido);
        return http.Response.bytes(utf8.encode(jsonEncode(responder(pedido))), estado);
      }),
    );
  }

  const libro = {
    'id_libro': 2,
    'titulo': 'Estructuras de Datos y Algoritmos',
    'autor': 'Alfred Aho et al.',
    'isbn': '978-847-82-9045-1',
    'edicion': '1ra Edición',
    'editorial': 'Pearson',
    'disciplina': 'Informática',
    'fecha_alta': '2026-01-17T19:32:02-03:00',
  };

  const ejemplar = {'id_ejemplar': 21, 'id_libro': 2, 'codigo_ejemplar': 'ALG-001', 'estado': 'prestado'};

  Map<String, Object?> prestamoJson({Map<String, Object?>? solicitud, bool renovado = false}) => {
    'id_prestamo': 1,
    'id_socio': 1,
    'id_ejemplar': 21,
    'id_reserva': null,
    'tipo': 'normal',
    'fecha_retiro': '2026-11-05T10:00:00-03:00',
    'fecha_vencimiento': '2026-11-14T18:00:00-03:00',
    'fecha_devolucion': null,
    'observacion_devolucion': null,
    'renovado': renovado,
    'estado': 'activo',
    'vencido': false,
    'dias_retraso': 0,
    'libro': libro,
    'ejemplar': ejemplar,
    'solicitud_renovacion': solicitud,
  };

  Map<String, Object?> pagina(List<Object?> datos) => {
    'data': datos,
    'meta': {'current_page': 1, 'last_page': 1, 'per_page': 50, 'total': datos.length},
  };

  group('préstamos', () {
    test('pide los activos con el tamaño de página máximo', () async {
      final repo = PrestamoRepositorioApi(cliente((_) => pagina([prestamoJson()])));

      final activos = await repo.activos();

      expect(pedidos.single.url.path, '/api/v1/prestamos');
      expect(pedidos.single.url.queryParameters, {'estado': 'activos', 'por_pagina': '50'});
      expect(activos.single.prestamo.idPrestamo, 1);
      expect(activos.single.prestamo.tipo, TipoPrestamo.normal);
      expect(activos.single.libro.titulo, 'Estructuras de Datos y Algoritmos');
      expect(activos.single.ejemplar.estado, EstadoEjemplar.prestado);
      expect(activos.single.prestamo.fechaVencimiento, DateTime(2026, 11, 14, 18));
      expect(activos.single.solicitud, isNull);
    });

    test('el historial pide los devueltos', () async {
      final repo = PrestamoRepositorioApi(cliente((_) => pagina([])));

      await repo.historial();

      expect(pedidos.single.url.queryParameters['estado'], 'devueltos');
    });

    test('lee la solicitud rechazada con el motivo de la biblioteca', () async {
      final repo = PrestamoRepositorioApi(
        cliente(
          (_) => pagina([
            prestamoJson(
              solicitud: {
                'id_solicitud': 9,
                'id_prestamo': 1,
                'id_socio': 1,
                'fecha_solicitud': '2026-11-07T09:00:00-03:00',
                'estado': 'rechazada',
                'fecha_resolucion': '2026-11-07T12:00:00-03:00',
                'motivo_resolucion': 'Hay otro socio esperando este libro.',
              },
            ),
          ]),
        ),
      );

      final item = (await repo.activos()).single;

      expect(item.tieneSolicitudPendiente, isFalse);
      expect(item.solicitud!.fueRechazada, isTrue);
      expect(item.solicitud!.motivoResolucion, 'Hay otro socio esperando este libro.');
    });

    test('pedir la renovación es un POST sin cuerpo sobre el préstamo', () async {
      final repo = PrestamoRepositorioApi(
        cliente(
          (_) => {
            'data': {
              'id_solicitud': 10,
              'id_prestamo': 1,
              'id_socio': 1,
              'fecha_solicitud': '2026-11-08T10:00:00-03:00',
              'estado': 'pendiente',
              'fecha_resolucion': null,
              'motivo_resolucion': null,
            },
          },
        ),
      );

      final solicitud = await repo.solicitarRenovacion(1);

      expect(pedidos.single.method, 'POST');
      expect(pedidos.single.url.path, '/api/v1/prestamos/1/solicitudes-renovacion');
      expect(pedidos.single.body, isEmpty);
      expect(solicitud.estado, EstadoSolicitud.pendiente);
    });

    test('un rechazo del servidor llega con su motivo', () async {
      final repo = PrestamoRepositorioApi(
        cliente(
          (_) => {
            'mensaje': 'El socio está sancionado y no puede renovar préstamos.',
            'codigo': 'regla_negocio',
            'motivos': ['El socio está sancionado y no puede renovar préstamos.'],
          },
          estado: 409,
        ),
      );

      await expectLater(
        repo.solicitarRenovacion(1),
        throwsA(isA<ReglaNegocioExcepcion>().having((e) => e.mensaje, 'mensaje', contains('sancionado'))),
      );
    });
  });

  group('reservas', () {
    Map<String, Object?> reservaJson({String estado = 'pendiente'}) => {
      'id_reserva': 100,
      'id_socio': 1,
      'id_ejemplar': 11,
      'fecha_inicio': '2026-11-10',
      'fecha_fin': '2026-11-19',
      'estado': estado,
      'vencida': false,
      'fecha_retiro': null,
      'fecha_cancelacion': null,
      'motivo_cancelacion': null,
      'fecha_creacion': '2026-11-08T10:00:00-03:00',
      'libro': libro,
      'ejemplar': {...ejemplar, 'id_ejemplar': 11, 'estado': 'reservado'},
    };

    test('las fechas sin hora se leen como días del calendario local', () async {
      final repo = ReservaRepositorioApi(cliente((_) => pagina([reservaJson()])));

      final reserva = (await repo.pendientes()).single.reserva;

      expect(pedidos.single.url.queryParameters, {'estado': 'pendientes', 'por_pagina': '50'});
      expect(reserva.fechaInicio, DateTime(2026, 11, 10));
      expect(reserva.fechaFin, DateTime(2026, 11, 19));
      expect(reserva.estado, EstadoReserva.pendiente);
    });

    test('al reservar manda sólo el ejemplar y el día de retiro', () async {
      final repo = ReservaRepositorioApi(cliente((_) => {'data': reservaJson()}));

      final creada = await repo.crear(idEjemplar: 11, fechaRetiro: DateTime(2026, 11, 10, 15, 30));

      expect(pedidos.single.url.path, '/api/v1/reservas');
      expect(jsonDecode(pedidos.single.body), {'id_ejemplar': 11, 'fecha_inicio': '2026-11-10'});
      expect(creada.ejemplar.estado, EstadoEjemplar.reservado);
    });

    test('cancelar sin motivo no lo manda, y con motivo sí', () async {
      final repo = ReservaRepositorioApi(cliente((_) => {'data': reservaJson(estado: 'cancelada')}));

      await repo.cancelar(100, '  ');
      expect(pedidos.single.url.path, '/api/v1/reservas/100/cancelacion');
      expect(jsonDecode(pedidos.single.body), isEmpty);

      await repo.cancelar(100, 'Lo conseguí prestado.');
      expect(jsonDecode(pedidos.last.body), {'motivo': 'Lo conseguí prestado.'});
    });

    test('el historial pide las retiradas y canceladas', () async {
      final repo = ReservaRepositorioApi(cliente((_) => pagina([reservaJson(estado: 'ejecutada')])));

      final historial = await repo.historial();

      expect(pedidos.single.url.queryParameters['estado'], 'finalizadas');
      expect(historial.single.reserva.estado, EstadoReserva.ejecutada);
    });
  });
}
