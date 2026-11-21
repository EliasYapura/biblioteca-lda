import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/modelos/reserva.dart';
import '../../../datos/proveedores.dart';
import '../../acceso/estado/sesion_estado.dart';

/// Reservas pendientes de retiro de un socio, por fecha de retiro comprometida.
///
/// Una consulta por socio, por el mismo motivo que los préstamos: al cambiar de cuenta
/// no se muestran las reservas del socio anterior.
final reservasPendientesDelSocioProvider = FutureProvider.autoDispose
    .family<List<ReservaDetallada>, int>(
      (ref, _) => ref.watch(reservaRepositorioProvider).pendientes(),
    );

/// Reservas ya retiradas o canceladas de un socio.
final reservasHistorialDelSocioProvider = FutureProvider.autoDispose
    .family<List<ReservaDetallada>, int>(
      (ref, _) => ref.watch(reservaRepositorioProvider).historial(),
    );

/// Reservas pendientes del socio de la sesión.
final reservasPendientesProvider = Provider<AsyncValue<List<ReservaDetallada>>>(
  (ref) => consultaDeLaSesion(ref, reservasPendientesDelSocioProvider.call),
);

/// Reservas ya retiradas o canceladas del socio de la sesión.
final reservasHistorialProvider = Provider<AsyncValue<List<ReservaDetallada>>>(
  (ref) => consultaDeLaSesion(ref, reservasHistorialDelSocioProvider.call),
);
