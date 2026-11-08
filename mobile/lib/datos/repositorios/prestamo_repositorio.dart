import '../modelos/prestamo.dart';
import '../modelos/solicitud_renovacion.dart';

/// Contrato de acceso a los préstamos del socio que tiene la sesión abierta.
///
/// Ningún método recibe el identificador del socio: la implementación lo toma de la
/// sesión activa. Así la aplicación no puede pedir los préstamos de otra persona
/// cambiando un parámetro, ni ahora ni cuando la Etapa 3 lo resuelva contra la API.
abstract interface class PrestamoRepositorio {
  /// Préstamos sin devolver, del más próximo a vencer al más lejano.
  ///
  /// Cada uno llega con su última solicitud de renovación, si la hay, para que la
  /// pantalla sepa si hay un pedido esperando respuesta.
  Future<List<PrestamoDetallado>> activos();

  /// Préstamos ya devueltos, del más reciente al más antiguo.
  Future<List<PrestamoDetallado>> historial();

  /// Pide la renovación de un préstamo (RF-12).
  ///
  /// **No renueva.** Deja una solicitud pendiente que resuelve el personal de la
  /// biblioteca desde el sistema web; hasta entonces el préstamo no cambia.
  ///
  /// Lanza [ReglaNegocioExcepcion] si el préstamo ya fue renovado, está vencido, el
  /// socio está sancionado o suspendido, o ya hay un pedido sin resolver.
  Future<SolicitudRenovacion> solicitarRenovacion(int idPrestamo);

  /// Solicitudes del socio, de la más reciente a la más antigua, para que pueda ver
  /// qué resolvió la biblioteca y por qué.
  Future<List<SolicitudRenovacion>> solicitudes();
}
