import '../modelos/libro.dart';
import '../repositorios/catalogo_repositorio.dart';
import '../repositorios/circulacion_repositorio.dart';
import 'cliente_api.dart';

/// Catálogo público sobre la API (`/catalogo/...`, sin token).
class CatalogoRepositorioApi implements CatalogoRepositorio {
  CatalogoRepositorioApi(this._api);

  final ClienteApi _api;

  @override
  Future<PaginaLibros> buscar(FiltrosCatalogo filtros, {int pagina = 1}) async {
    final json = await _api.get(
      'catalogo/libros',
      parametros: filtros.comoParametros(
        pagina: pagina,
        porPagina: CatalogoRepositorio.porPagina,
      ),
    );

    final meta = json['meta'] as Map<String, dynamic>;
    final criterios = json['criterios'] as Map<String, dynamic>? ?? const {};

    return PaginaLibros(
      libros: [
        for (final libro in (json['data'] as List).cast<Map<String, dynamic>>())
          Libro.desdeJson(libro),
      ],
      pagina: meta['current_page'] as int,
      ultimaPagina: meta['last_page'] as int,
      total: meta['total'] as int,
      diasNovedad: criterios['novedad_dias'] as int? ?? 0,
    );
  }

  @override
  Future<Libro> obtener(int idLibro) async {
    final json = await _api.get('catalogo/libros/$idLibro');

    return Libro.desdeJson(json['data'] as Map<String, dynamic>);
  }

  @override
  Future<List<String>> disciplinas() => _lista('catalogo/disciplinas');

  @override
  Future<List<String>> editoriales() => _lista('catalogo/editoriales');

  Future<List<String>> _lista(String ruta) async {
    final json = await _api.get(ruta);

    return (json['data'] as List).cast<String>();
  }
}

/// Circulación sobre la API. Necesita un [ClienteApi] con el token de la sesión.
class CirculacionRepositorioApi implements CirculacionRepositorio {
  CirculacionRepositorioApi(this._api);

  final ClienteApi _api;

  /// Límite de libros por consulta que admite el servidor.
  static const int maximoPorConsulta = 50;

  @override
  Future<Circulacion> deLibro(int idLibro) async {
    final json = await _api.get('catalogo/libros/$idLibro/circulacion');

    return Circulacion.desdeJson(json['data'] as Map<String, dynamic>);
  }

  @override
  Future<Map<int, Circulacion>> deLibros(List<int> ids) async {
    final unicos = ids.toSet().toList();
    final resultado = <int, Circulacion>{};

    // Una página del catálogo entra en una sola consulta; si alguna vez se piden más,
    // se parten en tramos del tamaño que acepta el servidor.
    for (var desde = 0; desde < unicos.length; desde += maximoPorConsulta) {
      final tramo = unicos.skip(desde).take(maximoPorConsulta);
      final json = await _api.get(
        'catalogo/circulacion',
        parametros: {'libros': tramo.join(',')},
      );

      for (final valor in (json['data'] as Map<String, dynamic>).values) {
        final circulacion = Circulacion.desdeJson(valor as Map<String, dynamic>);
        resultado[circulacion.idLibro] = circulacion;
      }
    }

    return resultado;
  }
}
