import '../modelos/libro.dart';

/// Contrato de la circulación de los libros: **sólo para socios autenticados**.
///
/// Es la información que una tienda protegería como precio: qué ejemplares concretos
/// hay y cuándo vence el próximo préstamo, que sale de los préstamos de otros socios.
abstract interface class CirculacionRepositorio {
  /// Circulación de un libro, con los ejemplares que se pueden reservar.
  ///
  /// Lanza [NoEncontradoExcepcion] si el libro no existe o fue dado de baja.
  Future<Circulacion> deLibro(int idLibro);

  /// Circulación de varios libros a la vez, sin el detalle de ejemplares. Los libros
  /// que no existen no aparecen en el resultado.
  Future<Map<int, Circulacion>> deLibros(List<int> ids);
}
