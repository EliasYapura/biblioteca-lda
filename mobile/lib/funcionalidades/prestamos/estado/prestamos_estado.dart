import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/modelos/prestamo.dart';
import '../../../datos/proveedores.dart';

/// Préstamos sin devolver del socio, del más próximo a vencer al más lejano.
final prestamosActivosProvider = FutureProvider<List<PrestamoDetallado>>(
  (ref) => ref.watch(prestamoRepositorioProvider).activos(),
);

/// Préstamos ya devueltos.
final prestamosHistorialProvider = FutureProvider<List<PrestamoDetallado>>(
  (ref) => ref.watch(prestamoRepositorioProvider).historial(),
);
