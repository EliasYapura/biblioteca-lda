import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/modelos/ejemplar.dart';
import '../../../datos/modelos/libro.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/catalogo_repositorio.dart';

/// Filtros activos del catálogo (RF-04). Al cambiar, [catalogoProvider] se recalcula.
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

  void limpiar() => state = const FiltrosCatalogo();
}

final filtrosProvider = NotifierProvider<FiltrosNotifier, FiltrosCatalogo>(
  FiltrosNotifier.new,
);

/// Resultado del catálogo según los filtros activos.
final catalogoProvider = FutureProvider<List<LibroConDisponibilidad>>(
  (ref) => ref
      .watch(catalogoRepositorioProvider)
      .buscar(ref.watch(filtrosProvider)),
);

/// Últimos libros ingresados (RF-06).
final novedadesProvider = FutureProvider<List<LibroConDisponibilidad>>(
  (ref) => ref.watch(catalogoRepositorioProvider).novedades(),
);

/// Un libro con su disponibilidad (RF-05).
final libroProvider = FutureProvider.family<LibroConDisponibilidad, int>(
  (ref, idLibro) => ref.watch(catalogoRepositorioProvider).obtener(idLibro),
);

/// Ejemplares disponibles de un libro, para elegir cuál reservar.
final ejemplaresDisponiblesProvider =
    FutureProvider.family<List<Ejemplar>, int>(
      (ref, idLibro) =>
          ref.watch(catalogoRepositorioProvider).ejemplaresDisponibles(idLibro),
    );

final disciplinasProvider = FutureProvider<List<String>>(
  (ref) => ref.watch(catalogoRepositorioProvider).disciplinas(),
);

final editorialesProvider = FutureProvider<List<String>>(
  (ref) => ref.watch(catalogoRepositorioProvider).editoriales(),
);
