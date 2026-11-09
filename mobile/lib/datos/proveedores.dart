import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import 'api/almacen_credenciales.dart';
import 'api/catalogo_repositorio_api.dart';
import 'api/cliente_api.dart';
import 'api/prestamo_repositorio_api.dart';
import 'api/sesion_repositorio_api.dart';
import 'local/base_local.dart';
import 'local/catalogo_repositorio_local.dart';
import 'local/prestamo_repositorio_local.dart';
import 'local/reserva_repositorio_local.dart';
import 'local/sesion_repositorio_local.dart';
import 'repositorios/catalogo_repositorio.dart';
import 'repositorios/circulacion_repositorio.dart';
import 'repositorios/prestamo_repositorio.dart';
import 'repositorios/reserva_repositorio.dart';
import 'repositorios/sesion_repositorio.dart';

/// Punto único de inyección de la capa de datos.
///
/// Las pantallas y el estado dependen de las **interfaces** de repositorio. Acá, y sólo
/// acá, se decide qué implementación se usa: la que consume la API del backend (`api/`)
/// o la local sobre datos ficticios (`local/`). Cambiar de una a otra no modifica
/// ninguna pantalla.
///
/// Todas las implementaciones salen de la misma fuente: mezclarlas haría que un libro
/// del servidor se reservara con un ejemplar de los datos locales.

/// De dónde salen los datos.
enum FuenteDatos {
  /// El backend Laravel, por la API. Es la fuente de la aplicación.
  api,

  /// Datos ficticios en el dispositivo. La usan las pruebas automatizadas y sirve
  /// para mostrar la aplicación sin un servidor a mano:
  /// `--dart-define=FUENTE_DATOS=local`.
  local;

  static FuenteDatos get delEntorno =>
      const String.fromEnvironment('FUENTE_DATOS') == 'local' ? local : api;
}

/// Fuente de datos de esta ejecución. Las pruebas la sobrescriben.
final fuenteDatosProvider = Provider<FuenteDatos>((ref) => FuenteDatos.delEntorno);

/// Política de reintentos de los providers: ninguno automático. Se pasa al
/// `ProviderScope` de la aplicación.
///
/// Por defecto, Riverpod vuelve a ejecutar hasta diez veces una consulta que falló,
/// con esperas crecientes, y mientras tanto la muestra como "cargando". Sin conexión,
/// el socio vería el esqueleto de carga cerca de un minuto antes de enterarse de qué
/// pasa, y la aplicación seguiría golpeando al servidor por su cuenta. Acá cada error
/// se muestra enseguida con su botón "Reintentar", y las listas se actualizan
/// deslizando hacia abajo: reintentar lo decide el socio.
Duration? sinReintentosAutomaticos(int intentos, Object error) => null;

/// Lo provee `main()` después de inicializar [SharedPreferences].
final preferenciasProvider = Provider<SharedPreferences>(
  (ref) => throw UnimplementedError(
    'preferenciasProvider debe sobreescribirse en main() con la instancia de '
    'SharedPreferences ya inicializada.',
  ),
);

// ====================================
// REPOSITORIOS
// ====================================

final sesionRepositorioProvider = Provider<SesionRepositorio>(
  (ref) => switch (ref.watch(fuenteDatosProvider)) {
    FuenteDatos.api => SesionRepositorioApi(
      ref.watch(clienteApiProvider),
      ref.watch(almacenCredencialesProvider),
    ),
    FuenteDatos.local => SesionRepositorioLocal(
      ref.watch(baseLocalProvider),
      ref.watch(preferenciasProvider),
    ),
  },
);

final catalogoRepositorioProvider = Provider<CatalogoRepositorio>(
  (ref) => switch (ref.watch(fuenteDatosProvider)) {
    FuenteDatos.api => CatalogoRepositorioApi(ref.watch(clienteApiProvider)),
    FuenteDatos.local => CatalogoRepositorioLocal(ref.watch(baseLocalProvider)),
  },
);

/// Circulación de los libros: sólo para socios autenticados.
final circulacionRepositorioProvider = Provider<CirculacionRepositorio>(
  (ref) => switch (ref.watch(fuenteDatosProvider)) {
    FuenteDatos.api => CirculacionRepositorioApi(ref.watch(clienteApiProvider)),
    FuenteDatos.local => CirculacionRepositorioLocal(ref.watch(baseLocalProvider)),
  },
);

final prestamoRepositorioProvider = Provider<PrestamoRepositorio>(
  (ref) => switch (ref.watch(fuenteDatosProvider)) {
    FuenteDatos.api => PrestamoRepositorioApi(ref.watch(clienteApiProvider)),
    FuenteDatos.local => PrestamoRepositorioLocal(
      ref.watch(baseLocalProvider),
      ref.watch(sesionRepositorioProvider),
    ),
  },
);

final reservaRepositorioProvider = Provider<ReservaRepositorio>(
  (ref) => switch (ref.watch(fuenteDatosProvider)) {
    FuenteDatos.api => ReservaRepositorioApi(ref.watch(clienteApiProvider)),
    FuenteDatos.local => ReservaRepositorioLocal(
      ref.watch(baseLocalProvider),
      ref.watch(sesionRepositorioProvider),
    ),
  },
);

// ====================================
// API
// ====================================

/// Cliente de la API del backend (`--dart-define=API_URL=...`). Uno solo para toda la
/// aplicación: sin sesión no manda token, y los endpoints públicos responden igual.
final clienteApiProvider = Provider<ClienteApi>((ref) {
  final almacen = ref.watch(almacenCredencialesProvider);
  final cliente = ClienteApi(
    cliente: ref.watch(clienteHttpProvider),
    token: almacen.leerToken,
    // El cliente no puede llamar al repositorio de sesión, que depende de él: sería
    // una dependencia circular. Avisa por un canal propio, y el estado de la sesión,
    // que escucha, la descarta y deja el aviso para la pantalla de ingreso.
    alVencerSesion: ref.watch(vencimientosDeSesionProvider).avisar,
  );
  ref.onDispose(cliente.cerrar);

  return cliente;
});

/// Canal por el que el cliente de la API avisa que el servidor rechazó el token.
final vencimientosDeSesionProvider = Provider<VencimientosDeSesion>((ref) {
  final vencimientos = VencimientosDeSesion();
  ref.onDispose(vencimientos.cerrar);

  return vencimientos;
});

/// Conexión HTTP de bajo nivel. Existe como provider aparte para que las pruebas la
/// reemplacen por un servidor simulado y ejerciten el resto del cableado tal cual.
final clienteHttpProvider = Provider<http.Client>((ref) => http.Client());

/// Dónde se guarda el token: el almacén cifrado del sistema operativo.
final almacenCredencialesProvider = Provider<AlmacenCredenciales>(
  (ref) => AlmacenCredencialesSeguro(),
);

/// Avisos de sesión vencida, sin datos: sólo importa que ocurrió.
class VencimientosDeSesion {
  // Sincrónico, para que la sesión se descarte antes de que la pantalla que hizo el
  // pedido reciba el error.
  final StreamController<void> _avisos = StreamController<void>.broadcast(sync: true);

  Stream<void> get avisos => _avisos.stream;

  void avisar() => _avisos.add(null);

  void cerrar() => _avisos.close();
}

// ====================================
// DATOS LOCALES
// ====================================

/// Base de datos ficticia en memoria. Única por ejecución de la aplicación.
final baseLocalProvider = Provider<BaseLocal>(
  (ref) => BaseLocal.sembrada(),
);
