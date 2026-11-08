import 'ejemplar.dart';

/// Libro del catálogo, tal como lo ve cualquiera, con cuenta o sin ella.
///
/// Espejo de `LibroPublicoResource` del backend. No trae información de circulación
/// (qué ejemplares hay, cuándo vuelve el próximo): eso es [Circulacion], que sólo
/// consulta un socio autenticado. De la disponibilidad sólo sabe si hay algún ejemplar
/// libre ([disponible]).
class Libro {
  const Libro({
    required this.idLibro,
    required this.titulo,
    required this.isbn,
    required this.autor,
    required this.edicion,
    required this.editorial,
    required this.disciplina,
    required this.fechaAlta,
    this.descripcion,
    this.descripcionBreve,
    this.portadaUrl,
    this.esNovedad = false,
    this.destacado = false,
    this.disponible = false,
    this.cantidadEjemplares = 0,
    this.activo = true,
  });

  factory Libro.desdeJson(Map<String, dynamic> json) => Libro(
    idLibro: json['id_libro'] as int,
    titulo: json['titulo'] as String,
    isbn: json['isbn'] as String,
    autor: json['autor'] as String,
    edicion: json['edicion'] as String,
    editorial: json['editorial'] as String,
    disciplina: json['disciplina'] as String,
    fechaAlta: fechaDesdeJson(json['fecha_alta']) ?? DateTime(1970),
    descripcion: json['descripcion'] as String?,
    descripcionBreve: json['descripcion_breve'] as String?,
    portadaUrl: json['portada_url'] as String?,
    esNovedad: json['es_novedad'] as bool? ?? false,
    destacado: json['destacado'] as bool? ?? false,
    disponible: json['disponible'] as bool? ?? false,
  );

  final int idLibro;
  final String titulo;
  final String isbn;
  final String autor;
  final String edicion;
  final String editorial;
  final String disciplina;
  final DateTime fechaAlta;

  /// Descripción completa. Sólo la trae el detalle.
  final String? descripcion;

  /// Descripción recortada para el listado.
  final String? descripcionBreve;

  /// Dirección de la portada, o `null` si el libro no tiene.
  final String? portadaUrl;

  /// Dado de alta dentro del plazo de novedad que fija la administración.
  final bool esNovedad;

  /// Marcado como destacado por el personal.
  final bool destacado;

  /// Al menos un ejemplar disponible.
  final bool disponible;

  /// Dato denormalizado del backend; sólo lo usa la base local.
  final int cantidadEjemplares;

  final bool activo;
}

/// Circulación de un libro: cuántos ejemplares tiene, cuántos están libres y, si no
/// queda ninguno, cuándo vence el próximo préstamo.
///
/// Información protegida: sale de los préstamos de otros socios. Espejo de la respuesta
/// de `GET /catalogo/libros/{id}/circulacion`.
class Circulacion {
  const Circulacion({
    required this.idLibro,
    required this.totalEjemplares,
    required this.ejemplaresDisponibles,
    this.proximaDevolucion,
    this.ejemplares = const [],
  });

  factory Circulacion.desdeJson(Map<String, dynamic> json) {
    final idLibro = json['id_libro'] as int;

    return Circulacion(
      idLibro: idLibro,
      totalEjemplares: json['total_ejemplares'] as int,
      ejemplaresDisponibles: json['ejemplares_disponibles'] as int,
      proximaDevolucion: fechaDesdeJson(json['proxima_devolucion']),
      ejemplares: [
        for (final e in (json['ejemplares'] as List? ?? const []).cast<Map<String, dynamic>>())
          Ejemplar(
            idEjemplar: e['id_ejemplar'] as int,
            idLibro: idLibro,
            codigoEjemplar: e['codigo_ejemplar'] as String,
            // La API sólo lista los ejemplares que se pueden reservar.
            estado: EstadoEjemplar.disponible,
          ),
      ],
    );
  }

  final int idLibro;

  /// Ejemplares activos del libro.
  final int totalEjemplares;

  /// Ejemplares en estado disponible.
  final int ejemplaresDisponibles;

  /// Vencimiento más próximo entre los préstamos activos. Sólo se informa si no hay
  /// ejemplares libres, y nunca es una fecha pasada.
  final DateTime? proximaDevolucion;

  /// Ejemplares disponibles, para elegir cuál reservar. Vacía en las consultas de
  /// varios libros a la vez.
  final List<Ejemplar> ejemplares;

  bool get hayDisponibles => ejemplaresDisponibles > 0;
}

/// Una página de resultados del catálogo.
class PaginaLibros {
  const PaginaLibros({
    required this.libros,
    required this.pagina,
    required this.ultimaPagina,
    required this.total,
    required this.diasNovedad,
  });

  final List<Libro> libros;
  final int pagina;
  final int ultimaPagina;

  /// Cantidad de libros que cumplen los filtros, entre todas las páginas.
  final int total;

  /// Criterio de novedad vigente, para poder explicarlo en pantalla.
  final int diasNovedad;

  bool get hayMas => pagina < ultimaPagina;
}

/// Fecha ISO 8601 de la API, en la hora local del dispositivo.
DateTime? fechaDesdeJson(Object? valor) =>
    valor is String ? DateTime.parse(valor).toLocal() : null;
