import '../../core/reglas/dias_habiles.dart';
import '../modelos/libro.dart';
import '../repositorios/catalogo_repositorio.dart';
import '../repositorios/circulacion_repositorio.dart';
import '../repositorios/excepciones.dart';
import 'base_local.dart';
import 'demora_simulada.dart';

/// Catálogo sobre la base local de datos ficticios.
///
/// Replica lo que hace el servidor (filtros, orden, paginado y criterio de novedad)
/// para que las pruebas automatizadas recorran la aplicación sin depender de él.
class CatalogoRepositorioLocal implements CatalogoRepositorio {
  CatalogoRepositorioLocal(this._base);

  final BaseLocal _base;

  /// Mismo valor por defecto que la configuración del backend.
  static const int diasNovedad = 30;

  @override
  Future<PaginaLibros> buscar(FiltrosCatalogo filtros, {int pagina = 1}) async {
    await DemoraSimulada.breve();

    final texto = filtros.texto.trim().toLowerCase();

    final resultado = _base.libros
        .where((libro) => libro.activo)
        .where(
          (libro) =>
              texto.isEmpty ||
              libro.titulo.toLowerCase().contains(texto) ||
              libro.autor.toLowerCase().contains(texto) ||
              libro.isbn.toLowerCase().contains(texto),
        )
        .where((l) => filtros.disciplina == null || l.disciplina == filtros.disciplina)
        .where((l) => filtros.editorial == null || l.editorial == filtros.editorial)
        .map(_publico)
        .where((l) => !filtros.soloDisponibles || l.disponible)
        .where((l) => !filtros.soloNovedades || l.esNovedad)
        .where((l) => !filtros.soloDestacados || l.destacado)
        .toList();

    resultado.sort((a, b) {
      final porCriterio = switch (filtros.orden) {
        OrdenCatalogo.tituloAscendente => a.titulo.compareTo(b.titulo),
        OrdenCatalogo.tituloDescendente => b.titulo.compareTo(a.titulo),
        OrdenCatalogo.masAntiguos => a.fechaAlta.compareTo(b.fechaAlta),
        OrdenCatalogo.masRecientes => b.fechaAlta.compareTo(a.fechaAlta),
      };

      // Mismo desempate que el servidor, para que el paginado sea estable.
      return porCriterio != 0 ? porCriterio : a.idLibro.compareTo(b.idLibro);
    });

    const tamano = CatalogoRepositorio.porPagina;
    final ultima = resultado.isEmpty ? 1 : (resultado.length / tamano).ceil();

    return PaginaLibros(
      libros: resultado.skip((pagina - 1) * tamano).take(tamano).toList(),
      pagina: pagina,
      ultimaPagina: ultima,
      total: resultado.length,
      diasNovedad: diasNovedad,
    );
  }

  @override
  Future<Libro> obtener(int idLibro) async {
    await DemoraSimulada.breve();

    final libro = _base.libroPorId(idLibro);
    if (libro == null || !libro.activo) {
      throw const NoEncontradoExcepcion('El libro no está en el catálogo.');
    }

    return _publico(libro);
  }

  @override
  Future<List<String>> disciplinas() async =>
      _base.libros.where((l) => l.activo).map((l) => l.disciplina).toSet().toList()
        ..sort();

  @override
  Future<List<String>> editoriales() async =>
      _base.libros.where((l) => l.activo).map((l) => l.editorial).toSet().toList()
        ..sort();

  /// El libro tal como lo devuelve el endpoint público.
  Libro _publico(Libro libro) {
    final descripcion = libro.descripcion;

    return Libro(
      idLibro: libro.idLibro,
      titulo: libro.titulo,
      isbn: libro.isbn,
      autor: libro.autor,
      edicion: libro.edicion,
      editorial: libro.editorial,
      disciplina: libro.disciplina,
      fechaAlta: libro.fechaAlta,
      descripcion: descripcion,
      descripcionBreve: descripcion,
      destacado: libro.destacado,
      esNovedad: !libro.fechaAlta.isBefore(
        DateTime.now().subtract(const Duration(days: diasNovedad)),
      ),
      disponible: _base
          .ejemplaresDeLibro(libro.idLibro)
          .any((e) => e.estaDisponible),
      cantidadEjemplares: libro.cantidadEjemplares,
    );
  }
}

/// Circulación sobre la base local.
class CirculacionRepositorioLocal implements CirculacionRepositorio {
  CirculacionRepositorioLocal(this._base);

  final BaseLocal _base;

  @override
  Future<Circulacion> deLibro(int idLibro) async {
    await DemoraSimulada.breve();

    final libro = _base.libroPorId(idLibro);
    if (libro == null || !libro.activo) {
      throw const NoEncontradoExcepcion('El libro no está en el catálogo.');
    }

    return _circulacion(idLibro, conEjemplares: true);
  }

  @override
  Future<Map<int, Circulacion>> deLibros(List<int> ids) async {
    await DemoraSimulada.breve();

    return {
      for (final id in ids.toSet())
        if (_base.libroPorId(id) case final libro? when libro.activo)
          id: _circulacion(id, conEjemplares: false),
    };
  }

  /// Calcula la disponibilidad real del libro a partir de sus ejemplares, sin usar el
  /// contador denormalizado `libros.cantidad_ejemplares`.
  Circulacion _circulacion(int idLibro, {required bool conEjemplares}) {
    final ejemplares = _base.ejemplaresDeLibro(idLibro);
    final disponibles = ejemplares.where((e) => e.estaDisponible).toList();

    DateTime? proxima;
    if (disponibles.isEmpty) {
      final ids = ejemplares.map((e) => e.idEjemplar).toSet();

      // Sólo cuentan los vencimientos que todavía no pasaron. Un préstamo
      // vencido y sin devolver no permite anunciar ninguna fecha: el ejemplar
      // debería haber vuelto y no volvió, así que no se sabe cuándo estará.
      // Anunciar su vencimiento sería prometer una fecha ya cumplida.
      final vencimientos =
          _base.prestamos
              .where((p) => p.estaActivo && ids.contains(p.idEjemplar))
              .map((p) => p.fechaVencimiento)
              .where((fecha) => !DiasHabiles.estaVencido(fecha))
              .toList()
            ..sort();

      proxima = vencimientos.isEmpty ? null : vencimientos.first;
    }

    return Circulacion(
      idLibro: idLibro,
      totalEjemplares: ejemplares.length,
      ejemplaresDisponibles: disponibles.length,
      proximaDevolucion: proxima,
      ejemplares: conEjemplares ? disponibles : const [],
    );
  }
}
