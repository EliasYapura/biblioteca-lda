import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../datos/proveedores.dart';
import '../../funcionalidades/acceso/estado/sesion_estado.dart';
import '../../funcionalidades/prestamos/estado/prestamos_estado.dart';
import 'planificador_avisos.dart';
import 'servicio_avisos.dart';

/// Servicio de avisos en uso. En las pruebas se sustituye por [ServicioAvisosNulo].
final servicioAvisosProvider = Provider<ServicioAvisos>(
  (ref) => ServicioAvisosLocal(),
);

/// Si el socio tiene activados los avisos de vencimiento (RF-13).
///
/// Arranca apagado: la aplicación no programa nada ni pide permisos hasta que el socio
/// lo pide expresamente desde su perfil.
class AvisosNotifier extends Notifier<bool> {
  static const String _clave = 'avisos_vencimiento';

  @override
  bool build() => ref.watch(preferenciasProvider).getBool(_clave) ?? false;

  /// Pide el permiso del sistema y, si lo conceden, deja los avisos activados.
  ///
  /// Devuelve `false` si el socio rechazó el permiso, para que la pantalla pueda
  /// explicarle que tiene que habilitarlo desde los ajustes de Android.
  Future<bool> activar() async {
    final servicio = ref.read(servicioAvisosProvider);
    await servicio.inicializar();

    final concedido =
        await servicio.estanHabilitados() || await servicio.pedirPermiso();

    if (!concedido) return false;

    await _guardar(true);

    return true;
  }

  Future<void> desactivar() async {
    await ref.read(servicioAvisosProvider).cancelarTodo();
    await _guardar(false);
  }

  Future<void> _guardar(bool valor) async {
    state = valor;
    await ref.read(preferenciasProvider).setBool(_clave, valor);
  }
}

final avisosProvider = NotifierProvider<AvisosNotifier, bool>(
  AvisosNotifier.new,
);

/// Mantiene los avisos del dispositivo al día con los préstamos del socio.
///
/// Se recalcula sola cuando cambian los préstamos —porque se renovó uno, porque se
/// devolvió, o porque cambió la sesión— y vuelve a programar todo desde cero. Es un
/// provider con efecto: no produce un valor, su trabajo es la reprogramación. Para que
/// funcione tiene que haber alguien observándolo, y de eso se encarga el armazón de la
/// aplicación.
final sincronizadorAvisosProvider = Provider<void>((ref) {
  final servicio = ref.watch(servicioAvisosProvider);
  final habilitados = ref.watch(avisosProvider);
  final haySesion = ref.watch(sesionProvider) != null;

  if (!habilitados || !haySesion) {
    unawaited(servicio.cancelarTodo());

    return;
  }

  final activos = ref.watch(prestamosActivosProvider).value;
  if (activos == null) return;

  unawaited(servicio.reprogramar(PlanificadorAvisos.planificar(activos)));
});
