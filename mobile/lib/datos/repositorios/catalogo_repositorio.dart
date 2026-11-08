import '../modelos/ejemplar.dart';
import '../modelos/libro.dart';

/// Filtros del catálogo (RF-04).
class FiltrosCatalogo {
  const FiltrosCatalogo({
    this.texto = '',
    this.disciplina,
    this.editorial,
    this.soloDisponibles = false,
  });

  /// Búsqueda libre por título, autor o ISBN.
  final String texto;

  final String? disciplina;
  final String? editorial;

  /// Deja solo los libros con al menos un ejemplar disponible.
  final bool soloDisponibles;

  bool get estaVacio =>
      texto.trim().isEmpty &&
      disciplina == null &&
      editorial == null &&
      !soloDisponibles;

  FiltrosCatalogo copiarCon({
    String? texto,
    String? disciplina,
    String? editorial,
    bool? soloDisponibles,
    bool limpiarDisciplina = false,
    bool limpiarEditorial = false,
  }) => FiltrosCatalogo(
    texto: texto ?? this.texto,
    disciplina: limpiarDisciplina ? null : (disciplina ?? this.disciplina),
    editorial: limpiarEditorial ? null : (editorial ?? this.editorial),
    soloDisponibles: soloDisponibles ?? this.soloDisponibles,
  );
}

/// Contrato de acceso al catálogo.
///
/// En la Etapa 2 lo implementa [CatalogoRepositorioLocal] sobre datos ficticios; en la
/// Etapa 3 se agrega una implementación que consume la API REST y se cambia únicamente
/// el punto de inyección.
abstract interface class CatalogoRepositorio {
  /// Libros activos que cumplen los filtros, con su disponibilidad real.
  Future<List<LibroConDisponibilidad>> buscar(FiltrosCatalogo filtros);

  /// Un libro con su disponibilidad. Lanza [NoEncontradoExcepcion] si no existe.
  Future<LibroConDisponibilidad> obtener(int idLibro);

  /// Ejemplares disponibles de un libro, para elegir cuál reservar.
  Future<List<Ejemplar>> ejemplaresDisponibles(int idLibro);

  /// Últimos libros ingresados al catálogo (RF-06).
  Future<List<LibroConDisponibilidad>> novedades({int limite = 5});

  /// Disciplinas presentes en el catálogo, para el filtro.
  Future<List<String>> disciplinas();

  /// Editoriales presentes en el catálogo, para el filtro.
  Future<List<String>> editoriales();
}
