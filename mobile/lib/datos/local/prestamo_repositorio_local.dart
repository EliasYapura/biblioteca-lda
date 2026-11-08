import '../../core/reglas/reglas_biblioteca.dart';
import '../modelos/prestamo.dart';
import '../modelos/socio.dart';
import '../modelos/solicitud_renovacion.dart';
import '../repositorios/excepciones.dart';
import '../repositorios/prestamo_repositorio.dart';
import '../repositorios/sesion_repositorio.dart';
import 'base_local.dart';
import 'demora_simulada.dart';

/// Implementación de préstamos sobre la base local (Etapa 2).
///
/// El socio sale de la sesión activa, nunca de un parámetro.
class PrestamoRepositorioLocal implements PrestamoRepositorio {
  PrestamoRepositorioLocal(this._base, this._sesion);

  final BaseLocal _base;
  final SesionRepositorio _sesion;

  @override
  Future<List<PrestamoDetallado>> activos() async {
    await DemoraSimulada.breve();

    final lista = _mios().where((p) => p.estaActivo).toList()
      ..sort((a, b) => a.fechaVencimiento.compareTo(b.fechaVencimiento));

    return lista.map(_detallar).toList();
  }

  @override
  Future<List<PrestamoDetallado>> historial() async {
    await DemoraSimulada.breve();

    final lista = _mios().where((p) => p.estaDevuelto).toList()
      ..sort((a, b) => b.fechaDevolucion!.compareTo(a.fechaDevolucion!));

    return lista.map(_detallar).toList();
  }

  @override
  Future<List<SolicitudRenovacion>> solicitudes() async {
    await DemoraSimulada.breve();

    return _miasSolicitudes()
      ..sort((a, b) => b.fechaSolicitud.compareTo(a.fechaSolicitud));
  }

  @override
  Future<SolicitudRenovacion> solicitarRenovacion(int idPrestamo) async {
    await DemoraSimulada.escritura();

    final socio = _socioActual();
    final prestamo = _mios()
        .where((p) => p.idPrestamo == idPrestamo)
        .firstOrNull;

    if (prestamo == null) {
      throw const NoEncontradoExcepcion('El préstamo no existe.');
    }

    final motivo = ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
      item: _detallar(prestamo),
      socio: socio,
      prestamosDelSocio: _mios(),
    );

    if (motivo != null) {
      throw ReglaNegocioExcepcion.unica(motivo);
    }

    final solicitud = SolicitudRenovacion(
      idSolicitud: _base.nuevoIdSolicitud(),
      idPrestamo: idPrestamo,
      idSocio: socio.idSocio,
      fechaSolicitud: DateTime.now(),
      estado: EstadoSolicitud.pendiente,
    );

    _base.solicitudes.add(solicitud);

    // El préstamo no se toca: la renovación ocurre recién cuando la biblioteca
    // aprueba la solicitud desde el sistema web.
    return solicitud;
  }

  List<Prestamo> _mios() => _base.prestamosDeSocio(_socioActual().idSocio);

  List<SolicitudRenovacion> _miasSolicitudes() =>
      _base.solicitudesDeSocio(_socioActual().idSocio);

  Socio _socioActual() {
    final sesion = _sesion.sesionActual;
    if (sesion == null) {
      throw const NoEncontradoExcepcion('No hay una sesión abierta.');
    }

    return sesion.socio;
  }

  PrestamoDetallado _detallar(Prestamo prestamo) {
    final ejemplar = _base.ejemplarPorId(prestamo.idEjemplar)!;

    final solicitudes =
        _base.solicitudes
            .where((s) => s.idPrestamo == prestamo.idPrestamo)
            .toList()
          ..sort((a, b) => b.fechaSolicitud.compareTo(a.fechaSolicitud));

    return PrestamoDetallado(
      prestamo: prestamo,
      ejemplar: ejemplar,
      libro: _base.libroPorId(ejemplar.idLibro)!,
      solicitud: solicitudes.firstOrNull,
    );
  }
}
