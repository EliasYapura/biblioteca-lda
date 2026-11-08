import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/sesion_repositorio.dart';

/// Sesión activa de la aplicación. `null` cuando no hay nadie ingresado.
///
/// Es la única fuente de verdad sobre quién está usando la aplicación: la guarda de
/// rutas y las pantallas la leen de acá.
class SesionNotifier extends Notifier<Sesion?> {
  @override
  Sesion? build() => ref.watch(sesionRepositorioProvider).sesionActual;

  SesionRepositorio get _repositorio => ref.read(sesionRepositorioProvider);

  /// Recupera la sesión guardada en el dispositivo, si hay alguna.
  Future<void> restaurar() async {
    state = await _repositorio.restaurar();
  }

  /// Ingresa y deja la sesión activa. Propaga [CredencialesInvalidasExcepcion].
  Future<void> ingresar({
    required String nombreUsuario,
    required String password,
  }) async {
    state = await _repositorio.ingresar(
      nombreUsuario: nombreUsuario,
      password: password,
    );
  }

  Future<void> cerrar() async {
    await _repositorio.cerrarSesion();
    state = null;
  }
}

final sesionProvider = NotifierProvider<SesionNotifier, Sesion?>(
  SesionNotifier.new,
);
