import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../datos/modelos/libro.dart';
import '../../../datos/modelos/prestamo.dart';
import '../../../datos/modelos/reserva.dart';
import '../../../datos/modelos/socio.dart';
import '../../acceso/estado/sesion_estado.dart';
import '../../catalogo/estado/catalogo_estado.dart';
import '../../prestamos/estado/prestamos_estado.dart';
import '../../reservas/estado/reservas_estado.dart';

/// Estado consolidado de la cuenta, que alimenta el panel de inicio (RF-14).
///
/// Reúne en un solo objeto lo que hoy está repartido entre perfil, préstamos y reservas,
/// para que la primera pantalla responda de una sola mirada: cuántos libros tengo,
/// cuándo vence el próximo, si tengo algo para retirar y si estoy sancionado.
class ResumenCuenta {
  const ResumenCuenta({
    required this.prestamosActivos,
    required this.reservasPendientes,
    required this.novedades,
    required this.sancionado,
    this.socio,
  });

  final List<PrestamoDetallado> prestamosActivos;
  final List<ReservaDetallada> reservasPendientes;
  final List<Libro> novedades;
  final bool sancionado;

  /// Socio de la sesión, para consultar su suspensión y sus sanciones acumuladas.
  final Socio? socio;

  bool get suspendido => socio?.suspensionVigente() ?? false;

  DateTime? get suspendidoHasta => socio?.suspendidoHasta;

  int get sancionesAcumuladas => socio?.sancionesVigentes() ?? 0;

  /// Préstamos con una solicitud de renovación esperando respuesta.
  List<PrestamoDetallado> get renovacionesPendientes =>
      prestamosActivos.where((p) => p.tieneSolicitudPendiente).toList();

  int get cupoUsado => prestamosActivos.length;

  int get cupoTotal => ReglasBiblioteca.maximoPrestamosActivos;

  bool get cupoLleno => cupoUsado >= cupoTotal;

  /// Préstamo que vence primero, o `null` si no hay ninguno activo.
  PrestamoDetallado? get proximoAVencer =>
      prestamosActivos.isEmpty ? null : prestamosActivos.first;

  List<PrestamoDetallado> get vencidos =>
      prestamosActivos.where((p) => p.prestamo.estaVencido()).toList();

  bool get tieneVencidos => vencidos.isNotEmpty;

  /// Reservas cuyo plazo de retiro ya pasó.
  List<ReservaDetallada> get retirosAtrasados => reservasPendientes
      .where((r) => r.reserva.plazoVencido())
      .toList();

  /// `true` si hay algo que el socio debería atender.
  bool get requiereAtencion =>
      sancionado || suspendido || tieneVencidos || retirosAtrasados.isNotEmpty;
}

/// Combina las tres consultas del panel en un solo estado.
///
/// Se resuelve de forma sincrónica a partir de los `AsyncValue` de cada provider en
/// lugar de encadenar `await ref.watch(...)`: encadenarlos haría que cada vez que una
/// de las consultas pasa de cargando a cargada se reinicie el cálculo entero, y el
/// panel quedaría cargando para siempre.
final resumenCuentaProvider = Provider<AsyncValue<ResumenCuenta>>((ref) {
  final prestamos = ref.watch(prestamosActivosProvider);
  final reservas = ref.watch(reservasPendientesProvider);
  final novedades = ref.watch(novedadesProvider);
  final socio = ref.watch(sesionProvider)?.socio;

  // Un error sólo reemplaza al panel si no había nada cargado: si falla una
  // actualización, se sigue mostrando lo último que se obtuvo.
  for (final consulta in <AsyncValue<Object>>[prestamos, reservas, novedades]) {
    if (consulta.hasError && !consulta.hasValue) {
      return AsyncValue.error(
        consulta.error!,
        consulta.stackTrace ?? StackTrace.empty,
      );
    }
  }

  final listaPrestamos = prestamos.value;
  final listaReservas = reservas.value;
  final listaNovedades = novedades.value;

  if (listaPrestamos == null ||
      listaReservas == null ||
      listaNovedades == null) {
    return const AsyncValue.loading();
  }

  return AsyncValue.data(
    ResumenCuenta(
      prestamosActivos: listaPrestamos,
      reservasPendientes: listaReservas,
      novedades: listaNovedades,
      sancionado: socio?.sancionado ?? false,
      socio: socio,
    ),
  );
});

/// Recalcula todo lo que pudo cambiar después de reservar, cancelar o renovar.
///
/// Las operaciones modifican varias cosas a la vez —el préstamo o la reserva, la
/// disponibilidad del ejemplar en el catálogo y el resumen de la cuenta—, así que se
/// invalidan juntas en un solo lugar en lugar de que cada pantalla recuerde cuáles.
extension RefrescoDeCuenta on WidgetRef {
  void refrescarCuenta() {
    invalidate(prestamosActivosDelSocioProvider);
    invalidate(prestamosHistorialDelSocioProvider);
    invalidate(reservasPendientesDelSocioProvider);
    invalidate(reservasHistorialDelSocioProvider);
    invalidate(catalogoProvider);
    invalidate(novedadesProvider);
    invalidate(libroProvider);
    invalidate(circulacionProvider);
  }

  /// Vuelve a consultar la cuenta entera y espera la respuesta: es lo que hace deslizar
  /// hacia abajo en el panel, los préstamos, las reservas y el perfil.
  ///
  /// Espera todas las consultas aunque alguna falle, y después propaga el primer error
  /// para que la pantalla avise que no pudo actualizar. Lo ya cargado se sigue
  /// mostrando: sin conexión, el socio igual quiere ver cuándo vence cada libro.
  Future<void> actualizarCuenta() async {
    refrescarCuenta();

    Object? primerError;
    Future<void> consultar(Future<Object?> consulta) async {
      try {
        await consulta;
      } catch (e) {
        primerError ??= e;
      }
    }

    final idSocio = read(idSocioSesionProvider);

    await Future.wait([
      consultar(read(sesionProvider.notifier).actualizar()),
      if (idSocio != null) ...[
        consultar(read(prestamosActivosDelSocioProvider(idSocio).future)),
        consultar(read(prestamosHistorialDelSocioProvider(idSocio).future)),
        consultar(read(reservasPendientesDelSocioProvider(idSocio).future)),
        consultar(read(reservasHistorialDelSocioProvider(idSocio).future)),
      ],
      consultar(read(novedadesProvider.future)),
    ]);

    if (primerError case final error?) throw error;
  }
}
