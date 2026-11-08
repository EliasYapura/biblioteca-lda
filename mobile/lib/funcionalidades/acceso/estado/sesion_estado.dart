import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/excepciones.dart';
import '../../../datos/repositorios/sesion_repositorio.dart';

/// Sesión activa de la aplicación. `null` cuando no hay nadie ingresado.
///
/// Es la única fuente de verdad sobre quién está usando la aplicación: la guarda de
/// rutas y las pantallas la leen de acá.
///
/// La sesión también puede terminar sin que nadie la cierre: cuando el servidor
/// rechaza el token, el cliente de la API lo avisa por [vencimientosDeSesionProvider],
/// acá se le pide al repositorio que la descarte, el repositorio publica `null` y se
/// deja el aviso de sesión vencida para la pantalla de ingreso, adonde lleva la guarda
/// de rutas.
class SesionNotifier extends Notifier<Sesion?> {
  /// `true` mientras el usuario cierra la sesión: ese `null` no es un vencimiento.
  bool _cerrandoAPedido = false;

  @override
  Sesion? build() {
    final repositorio = ref.watch(sesionRepositorioProvider);
    final cambios = repositorio.cambios.listen(_alCambiar);
    final vencimientos = ref
        .watch(vencimientosDeSesionProvider)
        .avisos
        .listen((_) => _alVencer());
    ref.onDispose(() {
      cambios.cancel();
      vencimientos.cancel();
    });

    return repositorio.sesionActual;
  }

  SesionRepositorio get _repositorio => ref.read(sesionRepositorioProvider);

  /// El servidor rechazó el token. El repositorio publica el `null` y [_alCambiar] deja
  /// el aviso. Sin sesión abierta no hay nada que descartar: es, por ejemplo, el 401 de
  /// una clave equivocada.
  void _alVencer() {
    if (state != null) _repositorio.descartar();
  }

  void _alCambiar(Sesion? nueva) {
    final teniaSesion = state != null;
    state = nueva;

    if (nueva == null && teniaSesion && !_cerrandoAPedido) {
      ref
          .read(avisoSesionProvider.notifier)
          .mostrar(const SesionVencidaExcepcion().mensaje);
    }
  }

  /// Recupera la sesión guardada en el dispositivo, si hay alguna.
  Future<void> restaurar() async {
    state = await _repositorio.restaurar();
  }

  /// Ingresa y deja la sesión activa. Propaga [CredencialesInvalidasExcepcion],
  /// [AccesoDenegadoExcepcion] y los errores de conexión.
  Future<void> ingresar({
    required String nombreUsuario,
    required String password,
  }) async {
    state = await _repositorio.ingresar(
      nombreUsuario: nombreUsuario,
      password: password,
    );
    ref.read(avisoSesionProvider.notifier).limpiar();
  }

  Future<void> cerrar() async {
    _cerrandoAPedido = true;
    try {
      await _repositorio.cerrarSesion();
    } finally {
      _cerrandoAPedido = false;
    }
    state = null;
  }
}

final sesionProvider = NotifierProvider<SesionNotifier, Sesion?>(
  SesionNotifier.new,
);

/// Mensaje para la pantalla de ingreso cuando la sesión se cerró sola. `null` si no hay
/// nada que avisar.
class AvisoSesionNotifier extends Notifier<String?> {
  @override
  String? build() => null;

  void mostrar(String mensaje) => state = mensaje;

  void limpiar() => state = null;
}

final avisoSesionProvider = NotifierProvider<AvisoSesionNotifier, String?>(
  AvisoSesionNotifier.new,
);
