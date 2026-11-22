import '../modelos/prestamo.dart';
import '../modelos/reserva.dart';
import '../modelos/solicitud_renovacion.dart';
import '../repositorios/prestamo_repositorio.dart';
import '../repositorios/reserva_repositorio.dart';
import 'cliente_api.dart';

/// Cantidad máxima que admite el servidor por página. Los listados de la aplicación
/// muestran la primera página con ese tamaño: los préstamos activos son tres como
/// mucho, y del historial alcanza con los 50 más recientes, igual que el portal web.
const String _porPagina = '50';

List<Map<String, dynamic>> _datos(Map<String, dynamic> json) =>
    (json['data'] as List).cast<Map<String, dynamic>>();

/// Préstamos del socio sobre la API (`/prestamos`, `/solicitudes-renovacion`).
///
/// Ningún pedido lleva el identificador del socio: el servidor lo toma del token.
class PrestamoRepositorioApi implements PrestamoRepositorio {
  PrestamoRepositorioApi(this._api);

  final ClienteApi _api;

  @override
  Future<List<PrestamoDetallado>> activos() => _listar('activos');

  @override
  Future<List<PrestamoDetallado>> historial() => _listar('devueltos');

  Future<List<PrestamoDetallado>> _listar(String estado) async {
    final json = await _api.get(
      'prestamos',
      parametros: {'estado': estado, 'por_pagina': _porPagina},
    );

    return _datos(json).map(PrestamoDetallado.desdeJson).toList();
  }

  @override
  Future<SolicitudRenovacion> solicitarRenovacion(int idPrestamo) async {
    final json = await _api.post('prestamos/$idPrestamo/solicitudes-renovacion');

    return SolicitudRenovacion.desdeJson(json['data'] as Map<String, dynamic>);
  }

  @override
  Future<List<SolicitudRenovacion>> solicitudes() async {
    final json = await _api.get(
      'solicitudes-renovacion',
      parametros: {'por_pagina': _porPagina},
    );

    return _datos(json).map(SolicitudRenovacion.desdeJson).toList();
  }
}

/// Reservas del socio sobre la API (`/reservas`).
class ReservaRepositorioApi implements ReservaRepositorio {
  ReservaRepositorioApi(this._api);

  final ClienteApi _api;

  @override
  Future<List<ReservaDetallada>> pendientes() => _listar('pendientes');

  /// Retiradas y canceladas (docs/api-contrato.md, 10.1).
  @override
  Future<List<ReservaDetallada>> historial() => _listar('finalizadas');

  Future<List<ReservaDetallada>> _listar(String estado) async {
    final json = await _api.get(
      'reservas',
      parametros: {'estado': estado, 'por_pagina': _porPagina},
    );

    return _datos(json).map(ReservaDetallada.desdeJson).toList();
  }

  /// Manda sólo el ejemplar y el día de retiro. La fecha de fin la calcula el
  /// servidor, que además vuelve a verificar todas las reglas.
  @override
  Future<ReservaDetallada> crear({
    required int idEjemplar,
    required DateTime fechaRetiro,
  }) async {
    final json = await _api.post(
      'reservas',
      cuerpo: {
        'id_ejemplar': idEjemplar,
        'fecha_inicio': _soloFecha(fechaRetiro),
      },
    );

    return ReservaDetallada.desdeJson(json['data'] as Map<String, dynamic>);
  }

  @override
  Future<void> cancelar(int idReserva, String motivo) async {
    await _api.post(
      'reservas/$idReserva/cancelacion',
      cuerpo: {if (motivo.trim().isNotEmpty) 'motivo': motivo.trim()},
    );
  }

  /// `AAAA-MM-DD`, la fecha del calendario del dispositivo, sin hora ni zona.
  static String _soloFecha(DateTime fecha) =>
      '${fecha.year.toString().padLeft(4, '0')}-'
      '${fecha.month.toString().padLeft(2, '0')}-'
      '${fecha.day.toString().padLeft(2, '0')}';
}
