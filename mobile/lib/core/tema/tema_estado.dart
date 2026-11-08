import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../datos/proveedores.dart';

/// Modo de tema elegido por el socio (RF-16). Se recuerda en el dispositivo.
class TemaNotifier extends Notifier<ThemeMode> {
  static const String _clave = 'tema_modo';

  @override
  ThemeMode build() {
    final guardado = ref.watch(preferenciasProvider).getString(_clave);

    return ThemeMode.values.firstWhere(
      (modo) => modo.name == guardado,
      orElse: () => ThemeMode.system,
    );
  }

  Future<void> cambiar(ThemeMode modo) async {
    state = modo;
    await ref.read(preferenciasProvider).setString(_clave, modo.name);
  }

  /// Alterna entre claro y oscuro. Si está en automático, parte del opuesto al brillo
  /// que el sistema está mostrando.
  Future<void> alternar(Brightness brilloActual) async {
    final proximo = switch (state) {
      ThemeMode.light => ThemeMode.dark,
      ThemeMode.dark => ThemeMode.light,
      ThemeMode.system =>
        brilloActual == Brightness.dark ? ThemeMode.light : ThemeMode.dark,
    };

    await cambiar(proximo);
  }
}

final temaProvider = NotifierProvider<TemaNotifier, ThemeMode>(
  TemaNotifier.new,
);
