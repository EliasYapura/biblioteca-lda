import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import 'tema_estado.dart';

/// Botón para pasar del modo claro al oscuro y al revés (RF-16).
///
/// Está en el encabezado de todas las pantallas, con sesión o sin ella: elegir cómo se
/// ve la aplicación no depende de tener una cuenta. El perfil, además, permite volver a
/// seguir el tema del sistema.
class BotonTema extends ConsumerWidget {
  const BotonTema({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final brillo = ShadTheme.of(context).brightness;
    final oscuro = brillo == Brightness.dark;

    return Semantics(
      button: true,
      label: oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro',
      child: ShadIconButton.ghost(
        icon: Icon(oscuro ? LucideIcons.sun : LucideIcons.moon),
        onPressed: () => ref.read(temaProvider.notifier).alternar(brillo),
      ),
    );
  }
}
