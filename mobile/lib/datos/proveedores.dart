import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api/catalogo_repositorio_api.dart';
import 'api/cliente_api.dart';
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
/// acá, se decide qué implementación se usa: la local (`local/`) o la que consume la API
/// del backend (`api/`). Cambiar de una a otra no modifica ninguna pantalla.

/// Lo provee `main()` después de inicializar [SharedPreferences].
final preferenciasProvider = Provider<SharedPreferences>(
  (ref) => throw UnimplementedError(
    'preferenciasProvider debe sobreescribirse en main() con la instancia de '
    'SharedPreferences ya inicializada.',
  ),
);

/// Base de datos ficticia en memoria. Única por ejecución de la aplicación.
final baseLocalProvider = Provider<BaseLocal>(
  (ref) => BaseLocal.sembrada(),
);

final sesionRepositorioProvider = Provider<SesionRepositorio>(
  (ref) => SesionRepositorioLocal(
    ref.watch(baseLocalProvider),
    ref.watch(preferenciasProvider),
  ),
);

final catalogoRepositorioProvider = Provider<CatalogoRepositorio>(
  (ref) => CatalogoRepositorioLocal(ref.watch(baseLocalProvider)),
);

/// Circulación de los libros: sólo para socios autenticados.
final circulacionRepositorioProvider = Provider<CirculacionRepositorio>(
  (ref) => CirculacionRepositorioLocal(ref.watch(baseLocalProvider)),
);

/// Cliente de la API del backend (`--dart-define=API_URL=...`).
///
/// Las implementaciones de la API ([CatalogoRepositorioApi],
/// [CirculacionRepositorioApi]) ya existen y están probadas, pero todavía no se
/// inyectan arriba. Se cambian todas juntas cuando la sesión, los préstamos y las
/// reservas también hablen con la API: mezclar fuentes haría que un libro del servidor
/// se reservara con un ejemplar de los datos locales.
final clienteApiProvider = Provider<ClienteApi>((ref) {
  final cliente = ClienteApi();
  ref.onDispose(cliente.cerrar);

  return cliente;
});

final prestamoRepositorioProvider = Provider<PrestamoRepositorio>(
  (ref) => PrestamoRepositorioLocal(
    ref.watch(baseLocalProvider),
    ref.watch(sesionRepositorioProvider),
  ),
);

final reservaRepositorioProvider = Provider<ReservaRepositorio>(
  (ref) => ReservaRepositorioLocal(
    ref.watch(baseLocalProvider),
    ref.watch(sesionRepositorioProvider),
  ),
);
