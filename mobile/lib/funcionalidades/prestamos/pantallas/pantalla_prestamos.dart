import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/widgets/esqueletos.dart';
import '../../../core/widgets/pagina.dart';
import '../../acceso/estado/sesion_estado.dart';
import '../estado/prestamos_estado.dart';
import '../widgets/tarjeta_prestamo.dart';

/// Mis préstamos: activos e historial (RF-11), con renovación (RF-12).
class PantallaPrestamos extends ConsumerStatefulWidget {
  const PantallaPrestamos({super.key});

  @override
  ConsumerState<PantallaPrestamos> createState() => _PantallaPrestamosState();
}

class _PantallaPrestamosState extends ConsumerState<PantallaPrestamos> {
  String _pestania = 'activos';

  @override
  Widget build(BuildContext context) {
    return Pagina(
      titulo: 'Mis préstamos',
      subtitulo: 'Hasta ${ReglasBiblioteca.maximoPrestamosActivos} '
          'libros a la vez, por 7 días hábiles',
      child: ShadTabs<String>(
        value: _pestania,
        onChanged: (valor) => setState(() => _pestania = valor),
        tabs: [
          ShadTab(
            value: 'activos',
            content: const _Activos(),
            child: const Text('Activos'),
          ),
          ShadTab(
            value: 'historial',
            content: const _Historial(),
            child: const Text('Historial'),
          ),
        ],
      ),
    );
  }
}

class _Activos extends ConsumerWidget {
  const _Activos();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final activos = ref.watch(prestamosActivosProvider);
    final socio = ref.watch(sesionProvider)?.socio;

    return switch (activos) {
      AsyncData(:final value) when value.isEmpty => const EstadoVacio(
        icono: LucideIcons.bookOpen,
        titulo: 'No tenés libros prestados',
        detalle: 'Cuando retires un libro de la biblioteca, lo vas a ver acá.',
      ),
      AsyncData(:final value) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(height: 12),
          for (final item in value)
            TarjetaPrestamo(
              item: item,
              motivoNoRenovable: socio == null
                  ? 'No hay una sesión abierta.'
                  : ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
                      item: item,
                      socio: socio,
                      prestamosDelSocio: value
                          .map((d) => d.prestamo)
                          .toList(),
                    ),
            ),
        ],
      ),
      AsyncError(:final error) => _Error(error: error),
      _ => const EsqueletoListaOperaciones(),
    };
  }
}

class _Historial extends ConsumerWidget {
  const _Historial();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final historial = ref.watch(prestamosHistorialProvider);

    return switch (historial) {
      AsyncData(:final value) when value.isEmpty => const EstadoVacio(
        icono: LucideIcons.book,
        titulo: 'Todavía no devolviste ningún libro',
      ),
      AsyncData(:final value) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(height: 12),
          for (final item in value) TarjetaPrestamoDevuelto(item: item),
        ],
      ),
      AsyncError(:final error) => _Error(error: error),
      _ => const EsqueletoListaOperaciones(),
    };
  }
}

class _Error extends StatelessWidget {
  const _Error({required this.error});

  final Object error;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 12),
    child: ShadAlert.destructive(
      icon: const Icon(LucideIcons.circleAlert),
      title: const Text('No pudimos cargar tus préstamos'),
      description: Text('$error'),
    ),
  );
}
