import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../funcionalidades/acceso/estado/sesion_estado.dart';
import '../notificaciones/avisos_estado.dart';

/// Marco de la aplicación: la barra de navegación inferior y el contenido de la sección
/// activa.
///
/// Las cinco secciones son ramas independientes de [StatefulShellRoute], así que cada
/// una conserva su propio estado de navegación y de desplazamiento al cambiar de pestaña.
///
/// Es también el lugar donde se observa el sincronizador de avisos: vive mientras dura
/// la sesión, así que los avisos de vencimiento se mantienen al día ante cualquier
/// cambio en los préstamos, sin importar en qué sección esté el socio.
class Cascaron extends ConsumerWidget {
  const Cascaron({required this.navegacion, super.key});

  final StatefulNavigationShell navegacion;

  static const List<_Seccion> _secciones = [
    _Seccion('Inicio', LucideIcons.house),
    _Seccion('Catálogo', LucideIcons.library),
    _Seccion('Préstamos', LucideIcons.bookOpen),
    _Seccion('Reservas', LucideIcons.bookmark),
    _Seccion('Perfil', LucideIcons.userRound),
  ];

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final colores = ShadTheme.of(context).colorScheme;

    // Un visitante sólo puede usar el catálogo: la barra le ofrecería secciones que
    // lo mandarían al ingreso. En su lugar, el catálogo muestra el botón "Ingresar".
    if (ref.watch(sesionProvider) == null) {
      return Scaffold(backgroundColor: colores.background, body: navegacion);
    }

    ref.watch(sincronizadorAvisosProvider);

    return Scaffold(
      backgroundColor: colores.background,
      body: navegacion,
      bottomNavigationBar: DecoratedBox(
        decoration: BoxDecoration(
          border: Border(top: BorderSide(color: colores.border)),
        ),
        child: NavigationBar(
          selectedIndex: navegacion.currentIndex,
          onDestinationSelected: (indice) =>
              navegacion.goBranch(indice, initialLocation: false),
          backgroundColor: colores.background,
          indicatorColor: colores.primary.withValues(alpha: 0.12),
          surfaceTintColor: Colors.transparent,
          elevation: 0,
          height: 68,
          labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
          destinations: [
            for (final seccion in _secciones)
              NavigationDestination(
                icon: Icon(seccion.icono, color: colores.mutedForeground),
                selectedIcon: Icon(seccion.icono, color: colores.primary),
                label: seccion.etiqueta,
              ),
          ],
        ),
      ),
    );
  }
}

class _Seccion {
  const _Seccion(this.etiqueta, this.icono);

  final String etiqueta;
  final IconData icono;
}
