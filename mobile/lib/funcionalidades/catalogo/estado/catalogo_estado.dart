import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/modelos/libro.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/catalogo_repositorio.dart';
import '../../acceso/estado/sesion_estado.dart';

/// Filtros y orden del catálogo (RF-04). Al cambiar, [catalogoProvider] vuelve a
/// empezar desde la primera página.
class FiltrosNotifier extends Notifier<FiltrosCatalogo> {
  @override
  FiltrosCatalogo build() => const FiltrosCatalogo();

  void buscar(String texto) => state = state.copiarCon(texto: texto);

  void porDisciplina(String? disciplina) => state = disciplina == null
      ? state.copiarCon(limpiarDisciplina: true)
      : state.copiarCon(disciplina: disciplina);

  void porEditorial(String? editorial) => state = editorial == null
      ? state.copiarCon(limpiarEditorial: true)
      : state.copiarCon(editorial: editorial);

  void soloDisponibles(bool activo) =>
      state = state.copiarCon(soloDisponibles: activo);

  void soloNovedades(bool activo) =>
      state = state.copiarCon(soloNovedades: activo);

  void soloDestacados(bool activo) =>
      state = state.copiarCon(soloDestacados: activo);

  void ordenar(OrdenCatalogo orden) => state = state.copiarCon(orden: orden);

  /// Quita búsqueda y filtros. Conserva el orden elegido: no restringe resultados.
  void limpiar() => state = FiltrosCatalogo(orden: state.orden);
}

final filtrosProvider = NotifierProvider<FiltrosNotifier, FiltrosCatalogo>(
  FiltrosNotifier.new,
);

/// Libros cargados del catálogo, página por página.
class EstadoCatalogo {
  const EstadoCatalogo({
    required this.libros,
    required this.pagina,
    required this.ultimaPagina,
    required this.total,
    required this.diasNovedad,
    this.circulacion = const {},
    this.cargandoMas = false,
    this.errorAlCargarMas,
  });

  final List<Libro> libros;
  final int pagina;
  final int ultimaPagina;
  final int total;
  final int diasNovedad;

  /// Circulación de los libros cargados. Vacía para un visitante: es información
  /// protegida y la tarjeta muestra sólo si hay algún ejemplar disponible.
  final Map<int, Circulacion> circulacion;

  final bool cargandoMas;

  /// Error al pedir la página siguiente. Las páginas ya cargadas se conservan.
  final Object? errorAlCargarMas;

  bool get hayMas => pagina < ultimaPagina;

  EstadoCatalogo copiarCon({
    List<Libro>? libros,
    int? pagina,
    int? ultimaPagina,
    int? total,
    Map<int, Circulacion>? circulacion,
    bool? cargandoMas,
    Object? errorAlCargarMas,
    bool limpiarError = false,
  }) => EstadoCatalogo(
    libros: libros ?? this.libros,
    pagina: pagina ?? this.pagina,
    ultimaPagina: ultimaPagina ?? this.ultimaPagina,
    total: total ?? this.total,
    diasNovedad: diasNovedad,
    circulacion: circulacion ?? this.circulacion,
    cargandoMas: cargandoMas ?? this.cargandoMas,
    errorAlCargarMas: limpiarError ? null : (errorAlCargarMas ?? this.errorAlCargarMas),
  );
}

/// Catálogo paginado (RF-03 a RF-06).
///
/// Depende de los filtros y de la sesión: cualquier cambio de uno de los dos lo
/// reconstruye desde la página 1. Así el paginado se reinicia siempre que cambian los
/// criterios y los resultados nunca mezclan páginas de búsquedas distintas.
class CatalogoNotifier extends AsyncNotifier<EstadoCatalogo> {
  FiltrosCatalogo _filtros = const FiltrosCatalogo();
  bool _haySesion = false;

  @override
  Future<EstadoCatalogo> build() async {
    _filtros = ref.watch(filtrosProvider);
    _haySesion = ref.watch(sesionProvider.select((sesion) => sesion != null));

    final pagina = await ref
        .read(catalogoRepositorioProvider)
        .buscar(_filtros);

    return EstadoCatalogo(
      libros: pagina.libros,
      pagina: pagina.pagina,
      ultimaPagina: pagina.ultimaPagina,
      total: pagina.total,
      diasNovedad: pagina.diasNovedad,
      circulacion: await _circulacionDe(pagina.libros),
    );
  }

  /// Pide la página siguiente y la agrega al final. No hace nada si ya se está
  /// cargando una o si no quedan más.
  Future<void> cargarMas() async {
    final actual = state.value;
    if (actual == null || actual.cargandoMas || !actual.hayMas) return;

    final filtros = _filtros;
    state = AsyncData(actual.copiarCon(cargandoMas: true, limpiarError: true));

    try {
      final siguiente = await ref
          .read(catalogoRepositorioProvider)
          .buscar(filtros, pagina: actual.pagina + 1);
      final circulacion = await _circulacionDe(siguiente.libros);

      // Si mientras tanto cambiaron los filtros, esta página es de otra búsqueda.
      if (!ref.mounted || filtros != _filtros) return;

      final vistos = {for (final libro in actual.libros) libro.idLibro};

      state = AsyncData(
        actual.copiarCon(
          libros: [
            ...actual.libros,
            // Si el catálogo cambió entre una página y otra, un libro podría
            // correrse y repetirse: se descarta el duplicado.
            ...siguiente.libros.where((l) => !vistos.contains(l.idLibro)),
          ],
          pagina: siguiente.pagina,
          ultimaPagina: siguiente.ultimaPagina,
          total: siguiente.total,
          circulacion: {...actual.circulacion, ...circulacion},
          cargandoMas: false,
          // Se parte de `actual`, que puede traer el error de un intento anterior.
          limpiarError: true,
        ),
      );
    } catch (error) {
      if (!ref.mounted || filtros != _filtros) return;

      state = AsyncData(
        actual.copiarCon(cargandoMas: false, errorAlCargarMas: error),
      );
    }
  }

  /// La circulación sólo se pide con sesión. Si falla, el catálogo se muestra igual
  /// con la disponibilidad pública: no vale la pena perder el listado por eso.
  Future<Map<int, Circulacion>> _circulacionDe(List<Libro> libros) async {
    if (!_haySesion || libros.isEmpty) return const {};

    try {
      return await ref
          .read(circulacionRepositorioProvider)
          .deLibros([for (final libro in libros) libro.idLibro]);
    } catch (_) {
      return const {};
    }
  }
}

final catalogoProvider =
    AsyncNotifierProvider<CatalogoNotifier, EstadoCatalogo>(
      CatalogoNotifier.new,
    );

/// Novedades para el panel de inicio (RF-06): las más recientes dentro del plazo de
/// novedad que fija la administración.
final novedadesProvider = FutureProvider<List<Libro>>((ref) async {
  final pagina = await ref
      .watch(catalogoRepositorioProvider)
      .buscar(
        const FiltrosCatalogo(
          soloNovedades: true,
          orden: OrdenCatalogo.masRecientes,
        ),
      );

  return pagina.libros;
});

/// Detalle público de un libro (RF-05).
final libroProvider = FutureProvider.family<Libro, int>(
  (ref, idLibro) => ref.watch(catalogoRepositorioProvider).obtener(idLibro),
);

/// Circulación de un libro, con los ejemplares que se pueden reservar. Sólo se consulta
/// con sesión.
final circulacionProvider = FutureProvider.family<Circulacion, int>(
  (ref, idLibro) => ref.watch(circulacionRepositorioProvider).deLibro(idLibro),
);

final disciplinasProvider = FutureProvider<List<String>>(
  (ref) => ref.watch(catalogoRepositorioProvider).disciplinas(),
);

final editorialesProvider = FutureProvider<List<String>>(
  (ref) => ref.watch(catalogoRepositorioProvider).editoriales(),
);
