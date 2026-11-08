import 'package:animations/animations.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../datos/repositorios/sesion_repositorio.dart';
import '../../funcionalidades/acceso/estado/sesion_estado.dart';
import '../../funcionalidades/acceso/pantallas/pantalla_ingreso.dart';
import '../../funcionalidades/acceso/pantallas/pantalla_registro.dart';
import '../../funcionalidades/catalogo/pantallas/pantalla_catalogo.dart';
import '../../funcionalidades/catalogo/pantallas/pantalla_detalle_libro.dart';
import '../../funcionalidades/cuenta/pantallas/pantalla_carnet.dart';
import '../../funcionalidades/cuenta/pantallas/pantalla_inicio.dart';
import '../../funcionalidades/cuenta/pantallas/pantalla_perfil.dart';
import '../../funcionalidades/prestamos/pantallas/pantalla_prestamos.dart';
import '../../funcionalidades/reservas/pantallas/pantalla_reservas.dart';
import '../widgets/cascaron.dart';

/// Rutas de la aplicación, en un solo lugar para no repartir cadenas por las pantallas.
class Rutas {
  const Rutas._();

  static const String ingreso = '/ingreso';
  static const String registro = '/registro';

  static const String inicio = '/';
  static const String catalogo = '/catalogo';
  static const String prestamos = '/prestamos';
  static const String reservas = '/reservas';
  static const String perfil = '/perfil';
  static const String carnet = '/carnet';

  /// Pantallas de acceso: con sesión abierta no tienen sentido.
  static const Set<String> deAcceso = {ingreso, registro};

  static String detalleLibro(int idLibro) => '$catalogo/libro/$idLibro';

  /// Rutas a las que se puede entrar sin sesión: el acceso y el catálogo con el
  /// detalle de cada libro.
  static bool esPublica(String ubicacion) =>
      deAcceso.contains(ubicacion) ||
      ubicacion == catalogo ||
      ubicacion.startsWith('$catalogo/');

  /// Ingreso que, al completarse, vuelve a [destino] en lugar de ir al inicio.
  static String ingresoVolviendoA(String destino) =>
      Uri(path: ingreso, queryParameters: {'volver': destino}).toString();

  /// [destino] si es una ruta interna de la aplicación; si no, `null`.
  ///
  /// Una dirección que empieza con `//` o con un esquema apuntaría fuera de la
  /// aplicación: no se sigue.
  static String? destinoInterno(String? destino) =>
      destino != null && destino.startsWith('/') && !destino.startsWith('//')
      ? destino
      : null;
}

/// Envuelve una pantalla en una transición de eje compartido horizontal.
CustomTransitionPage<void> _conEjeCompartido(
  GoRouterState state,
  Widget pantalla,
) => CustomTransitionPage<void>(
  key: state.pageKey,
  child: pantalla,
  transitionDuration: const Duration(milliseconds: 300),
  reverseTransitionDuration: const Duration(milliseconds: 300),
  transitionsBuilder: (context, animacion, animacionSecundaria, child) =>
      SharedAxisTransition(
        animation: animacion,
        secondaryAnimation: animacionSecundaria,
        transitionType: SharedAxisTransitionType.horizontal,
        fillColor: ShadTheme.of(context).colorScheme.background,
        child: child,
      ),
);

/// Configuración de navegación, con la guarda de sesión.
///
/// - Sin sesión, el catálogo y el detalle de los libros se ven igual; el inicio lleva
///   al catálogo, y el resto de las rutas privadas, al ingreso.
/// - Con sesión, el ingreso y el registro llevan al panel de inicio, o a la ruta desde
///   la que se fue a ingresar.
///
/// La guarda es lo único que decide el acceso a las pantallas, para que no haya que
/// repetir la verificación en cada una.
final routerProvider = Provider<GoRouter>((ref) {
  // Puente entre Riverpod y go_router: el router se reevalúa cuando cambia la sesión.
  final notificador = ValueNotifier<Sesion?>(ref.read(sesionProvider));
  ref.onDispose(notificador.dispose);
  ref.listen<Sesion?>(
    sesionProvider,
    (_, siguiente) => notificador.value = siguiente,
  );

  return GoRouter(
    initialLocation: Rutas.inicio,
    refreshListenable: notificador,
    redirect: (context, state) {
      final haySesion = ref.read(sesionProvider) != null;
      final ubicacion = state.matchedLocation;

      if (!haySesion) {
        if (Rutas.esPublica(ubicacion)) return null;

        // Un visitante empieza por el catálogo, que es lo que puede usar.
        return ubicacion == Rutas.inicio ? Rutas.catalogo : Rutas.ingreso;
      }

      if (Rutas.deAcceso.contains(ubicacion)) {
        return Rutas.destinoInterno(state.uri.queryParameters['volver']) ??
            Rutas.inicio;
      }

      return null;
    },
    routes: [
      GoRoute(
        path: Rutas.ingreso,
        builder: (context, state) => const PantallaIngreso(),
      ),
      GoRoute(
        path: Rutas.registro,
        builder: (context, state) => const PantallaRegistro(),
      ),
      GoRoute(
        path: Rutas.carnet,
        builder: (context, state) => const PantallaCarnet(),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, navegacion) =>
            Cascaron(navegacion: navegacion),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: Rutas.inicio,
                // Desde las novedades también se abre el detalle de un libro,
                // así que el panel participa de la misma transición.
                pageBuilder: (context, state) =>
                    _conEjeCompartido(state, const PantallaInicio()),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: Rutas.catalogo,
                // El catálogo también va envuelto en la transición, aunque sea
                // la pantalla de fondo. Si no, al abrir el detalle sólo se mueve
                // la capa de arriba y al volver el fondo queda quieto, con lo
                // cual la vuelta se percibe como si no tuviera animación.
                // Envolviendo las dos, el eje compartido funciona de ida y de
                // vuelta.
                pageBuilder: (context, state) =>
                    _conEjeCompartido(state, const PantallaCatalogo()),
                routes: [
                  GoRoute(
                    path: 'libro/:id',
                    // Transición de eje compartido: el detalle entra desde el
                    // costado como una capa más del catálogo, en lugar del
                    // deslizamiento genérico de la plataforma.
                    pageBuilder: (context, state) => _conEjeCompartido(
                      state,
                      PantallaDetalleLibro(
                        idLibro:
                            int.tryParse(state.pathParameters['id'] ?? '') ?? 0,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: Rutas.prestamos,
                builder: (context, state) => const PantallaPrestamos(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: Rutas.reservas,
                builder: (context, state) => const PantallaReservas(),
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: Rutas.perfil,
                builder: (context, state) => const PantallaPerfil(),
              ),
            ],
          ),
        ],
      ),
    ],
  );
});
