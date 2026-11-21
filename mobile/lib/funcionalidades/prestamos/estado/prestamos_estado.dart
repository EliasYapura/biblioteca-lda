import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/modelos/prestamo.dart';
import '../../../datos/proveedores.dart';
import '../../acceso/estado/sesion_estado.dart';

/// Préstamos sin devolver de un socio, del más próximo a vencer al más lejano.
///
/// Cada socio tiene su propia consulta: al cambiar de cuenta en el mismo teléfono, la
/// del nuevo socio arranca cargando en lugar de mostrar los datos del anterior. El
/// número sólo distingue la consulta; el servidor responde por el dueño del token.
final prestamosActivosDelSocioProvider = FutureProvider.autoDispose
    .family<List<PrestamoDetallado>, int>(
      (ref, _) => ref.watch(prestamoRepositorioProvider).activos(),
    );

/// Préstamos ya devueltos de un socio.
final prestamosHistorialDelSocioProvider = FutureProvider.autoDispose
    .family<List<PrestamoDetallado>, int>(
      (ref, _) => ref.watch(prestamoRepositorioProvider).historial(),
    );

/// Préstamos sin devolver del socio de la sesión.
final prestamosActivosProvider = Provider<AsyncValue<List<PrestamoDetallado>>>(
  (ref) => consultaDeLaSesion(ref, prestamosActivosDelSocioProvider.call),
);

/// Préstamos ya devueltos del socio de la sesión.
final prestamosHistorialProvider =
    Provider<AsyncValue<List<PrestamoDetallado>>>(
      (ref) => consultaDeLaSesion(ref, prestamosHistorialDelSocioProvider.call),
    );
