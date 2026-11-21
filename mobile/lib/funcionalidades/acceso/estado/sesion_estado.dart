import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/misc.dart' show ProviderListenable;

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
  ///
  /// Si no se pudo verificar —la aplicación abrió sin conexión—, arranca sin sesión y lo
  /// deja anotado en [sesionSinVerificarProvider], para recuperarla con
  /// [reintentarRestaurar] cuando vuelva la red. Nunca falla: es parte del arranque.
  Future<void> restaurar() async {
    try {
      state = await _repositorio.restaurar();
    } on SinConexionExcepcion {
      ref.read(sesionSinVerificarProvider.notifier).marcar();
    } on ErrorServidorExcepcion {
      ref.read(sesionSinVerificarProvider.notifier).marcar();
    }
  }

  /// Vuelve a intentar recuperar la sesión que quedó sin verificar. Devuelve `true` si
  /// se recuperó y `false` si ya no valía; sin conexión, propaga el error.
  Future<bool> reintentarRestaurar() async {
    final sesion = await _repositorio.restaurar();
    ref.read(sesionSinVerificarProvider.notifier).resolver();
    state = sesion;

    if (sesion == null) {
      ref
          .read(avisoSesionProvider.notifier)
          .mostrar(const SesionVencidaExcepcion().mensaje);
    }

    return sesion != null;
  }

  /// Trae los datos de la cuenta al día: una sanción nueva, el fin de una suspensión.
  /// Sin conexión, propaga el error y deja la sesión como estaba.
  Future<void> actualizar() async {
    if (state == null) return;

    // Si el servidor rechaza el token, la sesión se cierra por el canal de
    // vencimientos, como en cualquier otro pedido.
    final sesion = await _repositorio.restaurar();
    if (sesion != null) state = sesion;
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
    ref.read(sesionSinVerificarProvider.notifier).resolver();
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

/// Número del socio de la sesión activa, o `null` sin sesión.
///
/// Sólo cambia cuando cambia la cuenta, no cuando se actualizan sus datos: lo observan
/// las consultas de datos propios del socio para saber de quién son.
final idSocioSesionProvider = Provider<int?>(
  (ref) => ref.watch(sesionProvider.select((sesion) => sesion?.socio.idSocio)),
);

/// Resultado de una consulta de datos propios del socio de la sesión, como sus
/// préstamos o sus reservas. Sin sesión, la lista está vacía y no se consulta nada.
///
/// [consulta] da la consulta de cada socio. Al ingresar con otra cuenta se observa una
/// consulta distinta, que arranca cargando: así nunca se muestran, ni por un instante,
/// los datos del socio anterior. Actualizar la misma cuenta, en cambio, conserva lo ya
/// cargado mientras llega la respuesta.
AsyncValue<List<T>> consultaDeLaSesion<T>(
  Ref ref,
  ProviderListenable<AsyncValue<List<T>>> Function(int idSocio) consulta,
) {
  final idSocio = ref.watch(idSocioSesionProvider);
  if (idSocio == null) return AsyncData(<T>[]);

  return ref.watch(consulta(idSocio));
}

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

/// `true` cuando hay una sesión guardada en el dispositivo que no se pudo verificar al
/// abrir la aplicación, porque no había conexión o el servidor no respondía.
///
/// Mientras tanto la aplicación funciona como para un visitante —el catálogo es
/// público—, pero ofrece recuperar la sesión en lugar de obligar a ingresar de nuevo.
class SesionSinVerificarNotifier extends Notifier<bool> {
  @override
  bool build() => false;

  void marcar() => state = true;

  void resolver() => state = false;
}

final sesionSinVerificarProvider =
    NotifierProvider<SesionSinVerificarNotifier, bool>(
      SesionSinVerificarNotifier.new,
    );
