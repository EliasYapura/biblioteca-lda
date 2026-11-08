import '../modelos/prestamo.dart';

/// Contrato de acceso a los préstamos del socio que tiene la sesión abierta.
///
/// Ningún método recibe el identificador del socio: la implementación lo toma de la
/// sesión activa. Así la aplicación no puede pedir los préstamos de otra persona
/// cambiando un parámetro, ni ahora ni cuando la Etapa 3 lo resuelva contra la API.
abstract interface class PrestamoRepositorio {
  /// Préstamos sin devolver, del más próximo a vencer al más lejano.
  Future<List<PrestamoDetallado>> activos();

  /// Préstamos ya devueltos, del más reciente al más antiguo.
  Future<List<PrestamoDetallado>> historial();

  /// Renueva un préstamo (RF-12) y devuelve el préstamo con su nueva fecha de
  /// vencimiento.
  ///
  /// Lanza [ReglaNegocioExcepcion] si el préstamo ya fue renovado, está vencido, no
  /// está activo, o el socio tiene otros préstamos vencidos.
  Future<PrestamoDetallado> renovar(int idPrestamo);
}
