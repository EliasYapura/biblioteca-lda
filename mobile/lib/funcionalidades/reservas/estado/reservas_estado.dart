import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/modelos/reserva.dart';
import '../../../datos/proveedores.dart';

/// Reservas pendientes de retiro, por fecha de retiro comprometida.
final reservasPendientesProvider = FutureProvider<List<ReservaDetallada>>(
  (ref) => ref.watch(reservaRepositorioProvider).pendientes(),
);

/// Reservas ya retiradas o canceladas.
final reservasHistorialProvider = FutureProvider<List<ReservaDetallada>>(
  (ref) => ref.watch(reservaRepositorioProvider).historial(),
);
