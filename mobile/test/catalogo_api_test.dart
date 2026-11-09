import 'dart:convert';

import 'package:biblioteca_movil/datos/api/catalogo_repositorio_api.dart';
import 'package:biblioteca_movil/datos/api/cliente_api.dart';
import 'package:biblioteca_movil/datos/repositorios/catalogo_repositorio.dart';
import 'package:biblioteca_movil/datos/repositorios/excepciones.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

/// Repositorios del catálogo sobre la API, contra respuestas con la misma forma que
/// devuelve el backend (ver backend/tests/Feature/Api/CatalogoApiTest.php).
void main() {
  const base = 'http://servidor.test/api/v1';

  final pedidos = <http.Request>[];

  /// Cliente que responde según la ruta pedida.
  ClienteApi cliente(Map<String, Object> respuestas) {
    pedidos.clear();

    return ClienteApi(
      base: base,
      cliente: MockClient((pedido) async {
        pedidos.add(pedido);
        final ruta = pedido.url.path.replaceFirst('/api/v1/', '');
        final cuerpo = respuestas[ruta];

        if (cuerpo == null) {
          return http.Response(
            jsonEncode({'mensaje': 'El recurso solicitado no existe.', 'codigo': 'no_encontrado'}),
            404,
          );
        }

        return http.Response.bytes(utf8.encode(jsonEncode(cuerpo)), 200);
      }),
    );
  }

  Map<String, Object?> libroJson({int id = 3, String? portada, bool destacado = false}) => {
    'id_libro': id,
    'titulo': 'Patrones de Diseño',
    'autor': 'Erich Gamma et al.',
    'isbn': '978-844-81-0644-7',
    'edicion': '1ra Edición',
    'editorial': 'Addison-Wesley',
    'disciplina': 'Informática',
    'fecha_alta': '2026-11-01T10:30:00-03:00',
    'descripcion_breve': 'Catálogo de soluciones reutilizables…',
    'portada_url': portada,
    'es_novedad': true,
    'destacado': destacado,
    'disponible': true,
  };

  Map<String, Object> pagina({required List<Object> libros, int actual = 1, int ultima = 1}) => {
    'data': libros,
    'links': {'first': '…', 'last': '…', 'prev': null, 'next': null},
    'meta': {'current_page': actual, 'last_page': ultima, 'per_page': 20, 'total': libros.length, 'from': 1, 'to': libros.length},
    'criterios': {'novedad_dias': 30},
  };

  group('catálogo público', () {
    test('traduce los filtros a los parámetros del contrato', () async {
      final repo = CatalogoRepositorioApi(cliente({'catalogo/libros': pagina(libros: [])}));

      await repo.buscar(
        const FiltrosCatalogo(
          texto: '  patrones  ',
          disciplina: 'Informática',
          soloDisponibles: true,
          soloDestacados: true,
          orden: OrdenCatalogo.masRecientes,
        ),
        pagina: 2,
      );

      expect(pedidos.single.url.queryParameters, {
        'q': 'patrones',
        'disciplina': 'Informática',
        'disponibles': '1',
        'destacados': '1',
        'orden': '-fecha_alta',
        'page': '2',
        'por_pagina': '${CatalogoRepositorio.porPagina}',
      });
    });

    test('un filtro apagado no viaja', () async {
      final repo = CatalogoRepositorioApi(cliente({'catalogo/libros': pagina(libros: [])}));

      await repo.buscar(const FiltrosCatalogo());

      expect(
        pedidos.single.url.queryParameters.keys,
        unorderedEquals(['orden', 'page', 'por_pagina']),
      );
    });

    test('lee la página, el paginado y el criterio de novedad', () async {
      final repo = CatalogoRepositorioApi(
        cliente({
          'catalogo/libros': pagina(
            libros: [libroJson(portada: 'http://servidor.test/api/v1/catalogo/libros/3/portada?v=ab12cd34', destacado: true)],
            actual: 1,
            ultima: 4,
          ),
        }),
      );

      final resultado = await repo.buscar(const FiltrosCatalogo());
      final libro = resultado.libros.single;

      expect(resultado.pagina, 1);
      expect(resultado.ultimaPagina, 4);
      expect(resultado.hayMas, isTrue);
      expect(resultado.diasNovedad, 30);
      expect(libro.idLibro, 3);
      expect(libro.titulo, 'Patrones de Diseño');
      expect(libro.esNovedad, isTrue);
      expect(libro.destacado, isTrue);
      expect(libro.disponible, isTrue);
      expect(libro.portadaUrl, endsWith('portada?v=ab12cd34'));
      expect(libro.descripcion, isNull, reason: 'El listado sólo trae la descripción breve.');
      // La hora de la biblioteca tal como la manda el servidor, sin importar en qué
      // zona esté configurado el teléfono.
      expect(libro.fechaAlta, DateTime(2026, 11, 1, 10, 30));
    });

    test('el detalle trae la descripción completa', () async {
      final repo = CatalogoRepositorioApi(
        cliente({
          'catalogo/libros/3': {
            'data': {...libroJson(), 'descripcion': 'Reseña completa.'},
          },
        }),
      );

      expect((await repo.obtener(3)).descripcion, 'Reseña completa.');
    });

    test('un libro inexistente o dado de baja es NoEncontrado', () async {
      final repo = CatalogoRepositorioApi(cliente({}));

      expect(() => repo.obtener(99), throwsA(isA<NoEncontradoExcepcion>()));
    });

    test('lee disciplinas y editoriales', () async {
      final repo = CatalogoRepositorioApi(
        cliente({
          'catalogo/disciplinas': {'data': ['Informática', 'Matemática']},
          'catalogo/editoriales': {'data': ['Pearson']},
        }),
      );

      expect(await repo.disciplinas(), ['Informática', 'Matemática']);
      expect(await repo.editoriales(), ['Pearson']);
    });
  });

  group('circulación', () {
    test('lee los ejemplares que se pueden reservar', () async {
      final repo = CirculacionRepositorioApi(
        cliente({
          'catalogo/libros/3/circulacion': {
            'data': {
              'id_libro': 3,
              'total_ejemplares': 5,
              'ejemplares_disponibles': 2,
              'proxima_devolucion': null,
              'ejemplares': [
                {'id_ejemplar': 14, 'codigo_ejemplar': 'INF-003-01'},
                {'id_ejemplar': 15, 'codigo_ejemplar': 'INF-003-02'},
              ],
            },
          },
        }),
      );

      final circulacion = await repo.deLibro(3);

      expect(circulacion.hayDisponibles, isTrue);
      expect(circulacion.totalEjemplares, 5);
      expect(circulacion.ejemplares.map((e) => e.codigoEjemplar), ['INF-003-01', 'INF-003-02']);
      expect(circulacion.ejemplares.every((e) => e.estaDisponible && e.idLibro == 3), isTrue);
    });

    test('lee la próxima devolución', () async {
      final repo = CirculacionRepositorioApi(
        cliente({
          'catalogo/libros/3/circulacion': {
            'data': {
              'id_libro': 3,
              'total_ejemplares': 1,
              'ejemplares_disponibles': 0,
              'proxima_devolucion': '2026-11-17T18:00:00-03:00',
              'ejemplares': [],
            },
          },
        }),
      );

      final circulacion = await repo.deLibro(3);

      expect(circulacion.hayDisponibles, isFalse);
      // Vence a las 18:00 de la biblioteca, no a las 21:00 de un teléfono en UTC.
      expect(circulacion.proximaDevolucion, DateTime(2026, 11, 17, 18));
    });

    test('consulta una página entera en un solo pedido', () async {
      final repo = CirculacionRepositorioApi(
        cliente({
          'catalogo/circulacion': {
            'data': {
              '1': {'id_libro': 1, 'total_ejemplares': 3, 'ejemplares_disponibles': 2, 'proxima_devolucion': null},
              '2': {'id_libro': 2, 'total_ejemplares': 1, 'ejemplares_disponibles': 0, 'proxima_devolucion': null},
            },
          },
        }),
      );

      final datos = await repo.deLibros([1, 2, 2, 7]);

      expect(pedidos.single.url.queryParameters['libros'], '1,2,7');
      expect(datos.keys, unorderedEquals([1, 2]));
      expect(datos[1]!.ejemplaresDisponibles, 2);
    });

    test('sin libros no hace ningún pedido', () async {
      final repo = CirculacionRepositorioApi(cliente({}));

      expect(await repo.deLibros([]), isEmpty);
      expect(pedidos, isEmpty);
    });

    test('más libros que el límite del servidor se piden en tramos', () async {
      final repo = CirculacionRepositorioApi(cliente({'catalogo/circulacion': {'data': {}}}));

      await repo.deLibros([for (var i = 1; i <= 60; i++) i]);

      expect(pedidos, hasLength(2));
      expect(pedidos.first.url.queryParameters['libros']!.split(','), hasLength(50));
      expect(pedidos.last.url.queryParameters['libros']!.split(','), hasLength(10));
    });
  });
}
