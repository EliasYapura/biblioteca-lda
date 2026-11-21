import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/widgets/error_con_reintento.dart';
import '../../../core/widgets/esqueletos.dart';
import '../../../core/widgets/pagina.dart';
import '../../acceso/estado/sesion_estado.dart';
import '../../cuenta/estado/panel_estado.dart';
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
      alRefrescar: ref.actualizarCuenta,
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
      AsyncValue(:final value?) when value.isEmpty => const EstadoVacio(
        icono: LucideIcons.bookOpen,
        titulo: 'No tiene libros prestados',
        detalle: 'Cuando retire un libro de la biblioteca, lo va a ver acá.',
      ),
      AsyncValue(:final value?) => Column(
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
      AsyncError(:final error) => Padding(
        padding: const EdgeInsets.only(top: 12),
        child: ErrorConReintento(
          titulo: 'No pudimos cargar sus préstamos',
          error: error,
          onReintentar: () => ref.invalidate(prestamosActivosDelSocioProvider),
        ),
      ),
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
      AsyncValue(:final value?) when value.isEmpty => const EstadoVacio(
        icono: LucideIcons.book,
        titulo: 'Todavía no devolvió ningún libro',
      ),
      AsyncValue(:final value?) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(height: 12),
          for (final item in value) TarjetaPrestamoDevuelto(item: item),
        ],
      ),
      AsyncError(:final error) => Padding(
        padding: const EdgeInsets.only(top: 12),
        child: ErrorConReintento(
          titulo: 'No pudimos cargar el historial',
          error: error,
          onReintentar: () => ref.invalidate(prestamosHistorialDelSocioProvider),
        ),
      ),
      _ => const EsqueletoListaOperaciones(),
    };
  }
}
