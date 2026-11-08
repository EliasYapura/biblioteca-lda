import '../../core/reglas/dias_habiles.dart';
import '../modelos/ejemplar.dart';
import '../modelos/libro.dart';
import '../repositorios/catalogo_repositorio.dart';
import '../repositorios/excepciones.dart';
import 'base_local.dart';
import 'demora_simulada.dart';

/// Implementación del catálogo sobre la base local de datos ficticios (Etapa 2).
class CatalogoRepositorioLocal implements CatalogoRepositorio {
  CatalogoRepositorioLocal(this._base);

  final BaseLocal _base;

  @override
  Future<List<LibroConDisponibilidad>> buscar(FiltrosCatalogo filtros) async {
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
        .where(
          (libro) =>
              filtros.disciplina == null ||
              libro.disciplina == filtros.disciplina,
        )
        .where(
          (libro) =>
              filtros.editorial == null || libro.editorial == filtros.editorial,
        )
        .map(_conDisponibilidad)
        .where((item) => !filtros.soloDisponibles || item.hayDisponibles)
        .toList();

    resultado.sort((a, b) => a.libro.titulo.compareTo(b.libro.titulo));

    return resultado;
  }

  @override
  Future<LibroConDisponibilidad> obtener(int idLibro) async {
    await DemoraSimulada.breve();

    final libro = _base.libroPorId(idLibro);
    if (libro == null || !libro.activo) {
      throw const NoEncontradoExcepcion('El libro no está en el catálogo.');
    }

    return _conDisponibilidad(libro);
  }

  @override
  Future<List<Ejemplar>> ejemplaresDisponibles(int idLibro) async {
    await DemoraSimulada.breve();

    return _base
        .ejemplaresDeLibro(idLibro)
        .where((e) => e.estaDisponible)
        .toList();
  }

  @override
  Future<List<LibroConDisponibilidad>> novedades({int limite = 5}) async {
    await DemoraSimulada.breve();

    final activos = _base.libros.where((l) => l.activo).toList()
      ..sort((a, b) => b.fechaAlta.compareTo(a.fechaAlta));

    return activos.take(limite).map(_conDisponibilidad).toList();
  }

  @override
  Future<List<String>> disciplinas() async {
    final valores = _base.libros
        .where((l) => l.activo)
        .map((l) => l.disciplina)
        .toSet()
        .toList()
      ..sort();

    return valores;
  }

  @override
  Future<List<String>> editoriales() async {
    final valores = _base.libros
        .where((l) => l.activo)
        .map((l) => l.editorial)
        .toSet()
        .toList()
      ..sort();

    return valores;
  }

  /// Calcula la disponibilidad real del libro a partir de sus ejemplares, sin usar el
  /// contador denormalizado `libros.cantidad_ejemplares`.
  LibroConDisponibilidad _conDisponibilidad(Libro libro) {
    final ejemplares = _base.ejemplaresDeLibro(libro.idLibro);
    final disponibles = ejemplares.where((e) => e.estaDisponible).length;

    DateTime? proxima;
    if (disponibles == 0) {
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

    return LibroConDisponibilidad(
      libro: libro,
      totalEjemplares: ejemplares.length,
      ejemplaresDisponibles: disponibles,
      proximaDevolucion: proxima,
    );
  }
}
