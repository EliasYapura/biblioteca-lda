import '../../core/reglas/dias_habiles.dart';
import '../../core/reglas/reglas_biblioteca.dart';
import '../modelos/ejemplar.dart';
import '../modelos/reserva.dart';
import '../modelos/socio.dart';
import '../repositorios/excepciones.dart';
import '../repositorios/reserva_repositorio.dart';
import '../repositorios/sesion_repositorio.dart';
import 'base_local.dart';
import 'demora_simulada.dart';

/// Implementación de reservas sobre la base local (Etapa 2).
class ReservaRepositorioLocal implements ReservaRepositorio {
  ReservaRepositorioLocal(this._base, this._sesion);

  final BaseLocal _base;
  final SesionRepositorio _sesion;

  @override
  Future<List<ReservaDetallada>> pendientes() async {
    await DemoraSimulada.breve();

    final lista = _mias().where((r) => r.estaPendiente).toList()
      ..sort((a, b) => a.fechaInicio.compareTo(b.fechaInicio));

    return lista.map(_detallar).toList();
  }

  @override
  Future<List<ReservaDetallada>> historial() async {
    await DemoraSimulada.breve();

    // Igual que la API: de la que se cerró (retiro o cancelación) más recientemente
    // a la más antigua.
    DateTime cierre(Reserva r) =>
        r.fechaRetiro ?? r.fechaCancelacion ?? r.fechaCreacion;
    final lista = _mias().where((r) => !r.estaPendiente).toList()
      ..sort((a, b) => cierre(b).compareTo(cierre(a)));

    return lista.map(_detallar).toList();
  }

  @override
  Future<ReservaDetallada> crear({
    required int idEjemplar,
    required DateTime fechaRetiro,
  }) async {
    await DemoraSimulada.escritura();

    final socio = _socioActual();
    final ejemplar = _base.ejemplarPorId(idEjemplar);

    if (ejemplar == null) {
      throw const NoEncontradoExcepcion('El ejemplar no existe.');
    }

    // Igual que el portal web: la fecha de retiro es, como mínimo, mañana.
    final hoy = DateTime.now();
    final retiro = DateTime(
      fechaRetiro.year,
      fechaRetiro.month,
      fechaRetiro.day,
    );

    if (!retiro.isAfter(DateTime(hoy.year, hoy.month, hoy.day))) {
      throw ReglaNegocioExcepcion.unica(
        'La fecha de retiro debe ser, como mínimo, mañana.',
      );
    }

    final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
      socio: socio,
      ejemplar: ejemplar,
      idLibro: ejemplar.idLibro,
      prestamosDelSocio: _base.prestamosDeSocio(socio.idSocio),
      reservasDelSocio: _mias().map(_detallar).toList(),
    );

    if (motivos.isNotEmpty) {
      throw ReglaNegocioExcepcion(motivos);
    }

    final reserva = Reserva(
      idReserva: _base.nuevoIdReserva(),
      idSocio: socio.idSocio,
      idEjemplar: idEjemplar,
      fechaInicio: retiro,
      fechaFin: _soloFecha(DiasHabiles.calcularFechaVencimiento(retiro)),
      estado: EstadoReserva.pendiente,
      fechaCreacion: DateTime.now(),
    );

    _base.reservas.add(reserva);
    _base.actualizarEjemplar(
      ejemplar.copiarCon(estado: EstadoEjemplar.reservado),
    );

    return _detallar(reserva);
  }

  @override
  Future<void> cancelar(int idReserva, String motivo) async {
    await DemoraSimulada.escritura();

    final reserva = _mias().where((r) => r.idReserva == idReserva).firstOrNull;

    if (reserva == null) {
      throw const NoEncontradoExcepcion('La reserva no existe.');
    }

    final impedimento = ReglasBiblioteca.motivoNoCancelable(reserva);
    if (impedimento != null) {
      throw ReglaNegocioExcepcion.unica(impedimento);
    }

    _base.actualizarReserva(
      reserva.copiarCon(
        estado: EstadoReserva.cancelada,
        fechaCancelacion: DateTime.now(),
        motivoCancelacion: motivo,
      ),
    );

    // El ejemplar vuelve a estar disponible para otro socio.
    final ejemplar = _base.ejemplarPorId(reserva.idEjemplar);
    if (ejemplar != null) {
      _base.actualizarEjemplar(
        ejemplar.copiarCon(estado: EstadoEjemplar.disponible),
      );
    }
  }

  List<Reserva> _mias() => _base.reservasDeSocio(_socioActual().idSocio);

  Socio _socioActual() {
    final sesion = _sesion.sesionActual;
    if (sesion == null) {
      throw const NoEncontradoExcepcion('No hay una sesión abierta.');
    }

    return sesion.socio;
  }

  ReservaDetallada _detallar(Reserva reserva) {
    final ejemplar = _base.ejemplarPorId(reserva.idEjemplar)!;

    return ReservaDetallada(
      reserva: reserva,
      ejemplar: ejemplar,
      libro: _base.libroPorId(ejemplar.idLibro)!,
    );
  }

  static DateTime _soloFecha(DateTime fecha) =>
      DateTime(fecha.year, fecha.month, fecha.day);
}
