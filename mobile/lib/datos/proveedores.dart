import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'local/base_local.dart';
import 'local/catalogo_repositorio_local.dart';
import 'local/prestamo_repositorio_local.dart';
import 'local/reserva_repositorio_local.dart';
import 'local/sesion_repositorio_local.dart';
import 'repositorios/catalogo_repositorio.dart';
import 'repositorios/prestamo_repositorio.dart';
import 'repositorios/reserva_repositorio.dart';
import 'repositorios/sesion_repositorio.dart';

/// Punto único de inyección de la capa de datos.
///
/// Las pantallas y el estado dependen de las **interfaces** de repositorio. Acá, y sólo
/// acá, se decide qué implementación se usa. En la Etapa 3 alcanza con cambiar estas
/// cuatro líneas por las implementaciones que consumen la API: ninguna pantalla se
/// modifica.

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
