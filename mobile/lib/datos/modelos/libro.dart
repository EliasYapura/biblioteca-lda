/// Libro del catálogo. Espejo de la tabla `libros`.
///
/// `cantidadEjemplares` es el dato denormalizado que mantiene el backend. Para mostrar
/// disponibilidad la aplicación no se apoya en ese número, sino en los ejemplares reales
/// (ver [LibroConDisponibilidad]).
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
    this.cantidadEjemplares = 0,
    this.activo = true,
  });

  final int idLibro;
  final String titulo;
  final String isbn;
  final String autor;
  final String edicion;
  final String editorial;
  final String disciplina;
  final int cantidadEjemplares;
  final bool activo;
  final DateTime fechaAlta;
}

/// Un libro junto con el estado real de sus ejemplares.
///
/// Es lo que necesita el catálogo (RF-05): cuántos ejemplares tiene, cuántos están
/// libres y, si no hay ninguno, cuándo se devuelve el próximo.
class LibroConDisponibilidad {
  const LibroConDisponibilidad({
    required this.libro,
    required this.totalEjemplares,
    required this.ejemplaresDisponibles,
    this.proximaDevolucion,
  });

  final Libro libro;

  /// Ejemplares activos del libro.
  final int totalEjemplares;

  /// Ejemplares en estado disponible.
  final int ejemplaresDisponibles;

  /// Fecha de vencimiento más próxima entre los préstamos activos del libro. Es `null`
  /// cuando hay ejemplares libres o cuando ninguno está prestado.
  final DateTime? proximaDevolucion;

  bool get hayDisponibles => ejemplaresDisponibles > 0;
}
