import '../modelos/libro.dart';

/// Criterio de orden del catálogo. [valor] es el parámetro `orden` de la API.
enum OrdenCatalogo {
  tituloAscendente('titulo', 'Título (A–Z)'),
  tituloDescendente('-titulo', 'Título (Z–A)'),
  masRecientes('-fecha_alta', 'Ingreso más reciente'),
  masAntiguos('fecha_alta', 'Ingreso más antiguo');

  const OrdenCatalogo(this.valor, this.etiqueta);

  final String valor;
  final String etiqueta;
}

/// Filtros y orden del catálogo (RF-04, RF-06).
class FiltrosCatalogo {
  const FiltrosCatalogo({
    this.texto = '',
    this.disciplina,
    this.editorial,
    this.soloDisponibles = false,
    this.soloNovedades = false,
    this.soloDestacados = false,
    this.orden = OrdenCatalogo.tituloAscendente,
  });

  /// Búsqueda libre por título, autor o ISBN.
  final String texto;

  final String? disciplina;
  final String? editorial;

  /// Deja solo los libros con al menos un ejemplar disponible.
  final bool soloDisponibles;

  final bool soloNovedades;
  final bool soloDestacados;
  final OrdenCatalogo orden;

  /// Sin búsqueda ni filtros. El orden no cuenta: no restringe resultados.
  bool get estaVacio =>
      texto.trim().isEmpty &&
      disciplina == null &&
      editorial == null &&
      !soloDisponibles &&
      !soloNovedades &&
      !soloDestacados;

  FiltrosCatalogo copiarCon({
    String? texto,
    String? disciplina,
    String? editorial,
    bool? soloDisponibles,
    bool? soloNovedades,
    bool? soloDestacados,
    OrdenCatalogo? orden,
    bool limpiarDisciplina = false,
    bool limpiarEditorial = false,
  }) => FiltrosCatalogo(
    texto: texto ?? this.texto,
    disciplina: limpiarDisciplina ? null : (disciplina ?? this.disciplina),
    editorial: limpiarEditorial ? null : (editorial ?? this.editorial),
    soloDisponibles: soloDisponibles ?? this.soloDisponibles,
    soloNovedades: soloNovedades ?? this.soloNovedades,
    soloDestacados: soloDestacados ?? this.soloDestacados,
    orden: orden ?? this.orden,
  );

  /// Parámetros de `GET /catalogo/libros`. Sólo se envía lo que restringe: un filtro
  /// apagado no viaja.
  Map<String, String> comoParametros({required int pagina, required int porPagina}) => {
    if (texto.trim().isNotEmpty) 'q': texto.trim(),
    'disciplina': ?disciplina,
    'editorial': ?editorial,
    if (soloDisponibles) 'disponibles': '1',
    if (soloNovedades) 'novedades': '1',
    if (soloDestacados) 'destacados': '1',
    'orden': orden.valor,
    'page': '$pagina',
    'por_pagina': '$porPagina',
  };

  @override
  bool operator ==(Object other) =>
      other is FiltrosCatalogo &&
      other.texto == texto &&
      other.disciplina == disciplina &&
      other.editorial == editorial &&
      other.soloDisponibles == soloDisponibles &&
      other.soloNovedades == soloNovedades &&
      other.soloDestacados == soloDestacados &&
      other.orden == orden;

  @override
  int get hashCode => Object.hash(
    texto,
    disciplina,
    editorial,
    soloDisponibles,
    soloNovedades,
    soloDestacados,
    orden,
  );
}

/// Contrato del catálogo **público**: se consulta sin cuenta.
///
/// No devuelve información de circulación; eso es [CirculacionRepositorio]. La
/// separación es la misma que la de la API, donde lo público y lo protegido son
/// endpoints distintos.
abstract interface class CatalogoRepositorio {
  /// Cantidad de libros por página.
  static const int porPagina = 20;

  /// Una página de resultados. La primera es la 1.
  Future<PaginaLibros> buscar(FiltrosCatalogo filtros, {int pagina = 1});

  /// Detalle de un libro, con la descripción completa.
  ///
  /// Lanza [NoEncontradoExcepcion] si no existe o fue dado de baja.
  Future<Libro> obtener(int idLibro);

  Future<List<String>> disciplinas();

  Future<List<String>> editoriales();
}
