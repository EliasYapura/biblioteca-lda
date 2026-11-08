import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/router/rutas.dart';
import '../../../core/widgets/esqueletos.dart';
import '../../../core/widgets/pagina.dart';
import '../estado/reservas_estado.dart';
import '../widgets/tarjeta_reserva.dart';

/// Mis reservas: pendientes e historial (RF-08), con cancelación (RF-09).
class PantallaReservas extends ConsumerStatefulWidget {
  const PantallaReservas({super.key});

  @override
  ConsumerState<PantallaReservas> createState() => _PantallaReservasState();
}

class _PantallaReservasState extends ConsumerState<PantallaReservas> {
  String _pestania = 'pendientes';

  @override
  Widget build(BuildContext context) {
    return Pagina(
      titulo: 'Mis reservas',
      subtitulo: 'Un ejemplar por libro, retirándolo en la fecha acordada',
      child: ShadTabs<String>(
        value: _pestania,
        onChanged: (valor) => setState(() => _pestania = valor),
        tabs: [
          ShadTab(
            value: 'pendientes',
            content: const _Pendientes(),
            child: const Text('Pendientes'),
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

class _Pendientes extends ConsumerWidget {
  const _Pendientes();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final pendientes = ref.watch(reservasPendientesProvider);

    return switch (pendientes) {
      AsyncData(:final value) when value.isEmpty => Column(
        children: [
          const EstadoVacio(
            icono: LucideIcons.bookmark,
            titulo: 'No tenés reservas pendientes',
            detalle: 'Buscá un libro en el catálogo y reservá un ejemplar.',
          ),
          ShadButton.outline(
            onPressed: () => context.go(Rutas.catalogo),
            leading: const Icon(LucideIcons.search, size: 15),
            child: const Text('Ir al catálogo'),
          ),
        ],
      ),
      AsyncData(:final value) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(height: 12),
          for (final item in value) TarjetaReserva(item: item),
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
    final historial = ref.watch(reservasHistorialProvider);

    return switch (historial) {
      AsyncData(:final value) when value.isEmpty => const EstadoVacio(
        icono: LucideIcons.bookmark,
        titulo: 'No hay reservas anteriores',
      ),
      AsyncData(:final value) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(height: 12),
          for (final item in value) TarjetaReservaCerrada(item: item),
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
      title: const Text('No pudimos cargar tus reservas'),
      description: Text('$error'),
    ),
  );
}
