import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shadcn_ui/shadcn_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'core/router/rutas.dart';
import 'core/tema/tema_app.dart';
import 'core/tema/tema_estado.dart';
import 'datos/proveedores.dart';
import 'funcionalidades/acceso/estado/sesion_estado.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Nombres de meses y días en español para `DateFormat` (RNF-02).
  initializeDateFormatting('es_AR');

  final preferencias = await SharedPreferences.getInstance();

  runApp(
    ProviderScope(
      retry: sinReintentosAutomaticos,
      overrides: [preferenciasProvider.overrideWithValue(preferencias)],
      child: const AppBiblioteca(),
    ),
  );
}

/// Restaura la sesión guardada antes de construir la navegación, para que la guarda de
/// rutas decida con la sesión ya cargada y no mande al ingreso a quien ya estaba dentro.
final _arranqueProvider = FutureProvider<void>(
  (ref) => ref.read(sesionProvider.notifier).restaurar(),
);

class AppBiblioteca extends ConsumerWidget {
  const AppBiblioteca({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final arranque = ref.watch(_arranqueProvider);

    if (!arranque.hasValue && !arranque.hasError) {
      return const _Arranque();
    }

    return ShadApp.router(
      title: 'Biblioteca',
      theme: TemaApp.claro,
      darkTheme: TemaApp.oscuro,
      themeMode: ref.watch(temaProvider),
      routerConfig: ref.watch(routerProvider),
      locale: const Locale('es', 'AR'),
      supportedLocales: const [Locale('es', 'AR'), Locale('es')],
    );
  }
}

/// Pantalla mínima mientras se restaura la sesión.
class _Arranque extends StatelessWidget {
  const _Arranque();

  @override
  Widget build(BuildContext context) => ShadApp(
    theme: TemaApp.claro,
    darkTheme: TemaApp.oscuro,
    home: const Center(child: CircularProgressIndicator()),
  );
}
