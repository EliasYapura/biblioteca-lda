import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/reglas/dias_habiles.dart';
import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/tema/tema_app.dart';
import '../../../core/widgets/dialogo.dart';
import '../../../datos/modelos/ejemplar.dart';
import '../../../datos/modelos/libro.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/excepciones.dart';
import '../../acceso/estado/sesion_estado.dart';
import '../../cuenta/estado/panel_estado.dart';
import '../../prestamos/estado/prestamos_estado.dart';
import '../../reservas/estado/reservas_estado.dart';
import '../estado/catalogo_estado.dart';
import '../widgets/tarjeta_libro.dart';

/// Detalle de un libro con su disponibilidad y la acción de reservar
/// (RF-05, RF-07, CU-03, CU-04).
class PantallaDetalleLibro extends ConsumerWidget {
  const PantallaDetalleLibro({required this.idLibro, super.key});

  final int idLibro;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final libro = ref.watch(libroProvider(idLibro));

    return SafeArea(
      bottom: false,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 0),
            child: Row(
              children: [
                ShadIconButton.ghost(
                  icon: const Icon(LucideIcons.arrowLeft),
                  onPressed: () => context.pop(),
                ),
                Expanded(
                  child: Text('Detalle del libro', style: tema.textTheme.muted),
                ),
              ],
            ),
          ),
          Expanded(
            child: switch (libro) {
              AsyncData(:final value) => _Contenido(item: value),
              AsyncError(:final error) => Padding(
                padding: const EdgeInsets.all(20),
                child: ShadAlert.destructive(
                  icon: const Icon(LucideIcons.circleAlert),
                  title: const Text('No pudimos cargar el libro'),
                  description: Text('$error'),
                ),
              ),
              _ => const Center(child: CircularProgressIndicator()),
            },
          ),
        ],
      ),
    );
  }
}

class _Contenido extends ConsumerWidget {
  const _Contenido({required this.item});

  final LibroConDisponibilidad item;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final libro = item.libro;

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(libro.titulo, style: tema.textTheme.h3),
          const SizedBox(height: 4),
          Text(libro.autor, style: tema.textTheme.lead),
          const SizedBox(height: 14),
          Align(
            alignment: Alignment.centerLeft,
            child: InsigniaDisponibilidad(item: item),
          ),
          const SizedBox(height: 18),

          ShadCard(
            title: const Text('Ficha'),
            child: Padding(
              padding: const EdgeInsets.only(top: 12),
              child: Column(
                children: [
                  _Fila(etiqueta: 'ISBN', valor: libro.isbn),
                  _Fila(etiqueta: 'Edición', valor: libro.edicion),
                  _Fila(etiqueta: 'Editorial', valor: libro.editorial),
                  _Fila(etiqueta: 'Disciplina', valor: libro.disciplina),
                  _Fila(
                    etiqueta: 'Ejemplares',
                    valor:
                        '${item.ejemplaresDisponibles} disponibles de '
                        '${item.totalEjemplares}',
                  ),
                  if (item.proximaDevolucion case final fecha?)
                    _Fila(
                      etiqueta: 'Próxima devolución',
                      valor: Fechas.corta(fecha),
                    ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),

          _BloqueReserva(item: item),
        ],
      ),
    );
  }
}

/// Decide si se puede reservar y, si no, explica por qué.
class _BloqueReserva extends ConsumerWidget {
  const _BloqueReserva({required this.item});

  final LibroConDisponibilidad item;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    final socio = ref.watch(sesionProvider)?.socio;
    final ejemplares = ref
        .watch(ejemplaresDisponiblesProvider(item.libro.idLibro))
        .value;
    final prestamos = ref.watch(prestamosActivosProvider).value;
    final reservas = ref.watch(reservasPendientesProvider).value;

    if (socio == null ||
        ejemplares == null ||
        prestamos == null ||
        reservas == null) {
      return const Center(child: CircularProgressIndicator());
    }

    if (ejemplares.isEmpty) {
      return ShadAlert(
        icon: const Icon(LucideIcons.info),
        title: const Text('Sin ejemplares disponibles'),
        description: Text(
          item.proximaDevolucion == null
              ? 'Por ahora no hay ninguna copia libre de este libro.'
              : 'El próximo ejemplar se devuelve el '
                    '${Fechas.corta(item.proximaDevolucion!)}. '
                    'Volvé a consultar después de esa fecha.',
        ),
      );
    }

    final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
      socio: socio,
      ejemplar: ejemplares.first,
      idLibro: item.libro.idLibro,
      prestamosDelSocio: prestamos.map((d) => d.prestamo).toList(),
      reservasDelSocio: reservas,
    );

    if (motivos.isNotEmpty) {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: colores.fondoDe(colores.atencion),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: colores.atencion.withValues(alpha: 0.35)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(
                  LucideIcons.triangleAlert,
                  size: 17,
                  color: colores.atencion,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'No podés reservar este libro',
                    style: tema.textTheme.small.copyWith(
                      fontWeight: FontWeight.w700,
                      color: colores.atencion,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            for (final motivo in motivos)
              Padding(
                padding: const EdgeInsets.only(bottom: 3),
                child: Text('• $motivo', style: tema.textTheme.small),
              ),
          ],
        ),
      );
    }

    return ShadButton(
      onPressed: () => _abrirDialogo(context, ref, ejemplares),
      leading: const Icon(LucideIcons.bookmark, size: 16),
      child: const Text('Reservar un ejemplar'),
    );
  }

  Future<void> _abrirDialogo(
    BuildContext context,
    WidgetRef ref,
    List<Ejemplar> ejemplares,
  ) async {
    await showShadDialog<void>(
      context: context,
      builder: (context) => _DialogoReserva(
        libro: item.libro,
        ejemplares: ejemplares,
      ),
    );
  }
}

/// Alta de reserva: elegir ejemplar y fecha de retiro (CU-04).
class _DialogoReserva extends ConsumerStatefulWidget {
  const _DialogoReserva({required this.libro, required this.ejemplares});

  final Libro libro;
  final List<Ejemplar> ejemplares;

  @override
  ConsumerState<_DialogoReserva> createState() => _DialogoReservaState();
}

class _DialogoReservaState extends ConsumerState<_DialogoReserva> {
  late Ejemplar _ejemplar = widget.ejemplares.first;

  /// Por omisión, mañana: es la fecha más temprana que admite el sistema.
  late DateTime _retiro = _manana();

  bool _enviando = false;
  String? _error;

  static DateTime _manana() {
    final hoy = DateTime.now();

    return DateTime(hoy.year, hoy.month, hoy.day + 1);
  }

  Future<void> _confirmar() async {
    setState(() {
      _enviando = true;
      _error = null;
    });

    try {
      await ref.read(reservaRepositorioProvider).crear(
        idEjemplar: _ejemplar.idEjemplar,
        fechaRetiro: _retiro,
      );

      if (!mounted) return;

      ref.refrescarCuenta();
      Navigator.of(context).pop();
      ShadToaster.of(context).show(
        ShadToast(
          title: const Text('Reserva registrada'),
          description: Text(
            'Pasá a retirar ${widget.libro.titulo} el '
            '${Fechas.corta(_retiro)}.',
          ),
        ),
      );
    } on ReglaNegocioExcepcion catch (e) {
      if (mounted) setState(() => _error = e.mensaje);
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);

    return DialogoBiblioteca(
      titulo: const Text('Reservar ejemplar'),
      descripcion: Text(widget.libro.titulo),
      acciones: [
        ShadButton.outline(
          onPressed: _enviando ? null : () => Navigator.of(context).pop(),
          child: const Text('Cancelar'),
        ),
        ShadButton(
          onPressed: _enviando ? null : _confirmar,
          child: _enviando
              ? const SizedBox(
                  height: 16,
                  width: 16,
                  child: CircularProgressIndicator(strokeWidth: 2),
                )
              : const Text('Confirmar reserva'),
        ),
      ],
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: ShadAlert.destructive(
                  icon: const Icon(LucideIcons.circleAlert),
                  description: Text(_error!),
                ),
              ),
            Text('Ejemplar', style: tema.textTheme.small),
            const SizedBox(height: 6),
            ShadSelect<int>(
              initialValue: _ejemplar.idEjemplar,
              options: [
                for (final ejemplar in widget.ejemplares)
                  ShadOption(
                    value: ejemplar.idEjemplar,
                    child: Text(ejemplar.codigoEjemplar),
                  ),
              ],
              selectedOptionBuilder: (context, value) => Text(
                widget.ejemplares
                    .firstWhere((e) => e.idEjemplar == value)
                    .codigoEjemplar,
              ),
              onChanged: (valor) {
                if (valor == null) return;
                setState(
                  () => _ejemplar = widget.ejemplares.firstWhere(
                    (e) => e.idEjemplar == valor,
                  ),
                );
              },
            ),
            const SizedBox(height: 14),
            Text('Fecha de retiro', style: tema.textTheme.small),
            const SizedBox(height: 6),
            ShadDatePicker(
              selected: _retiro,
              fromMonth: _manana(),
              formatDate: Fechas.corta,
              // El sistema exige que el retiro sea, como mínimo, mañana, y la
              // biblioteca abre de lunes a viernes.
              selectableDayPredicate: (dia) =>
                  !dia.isBefore(_manana()) &&
                  dia.weekday >= DateTime.monday &&
                  dia.weekday <= DateTime.friday,
              onChanged: (fecha) {
                if (fecha != null) setState(() => _retiro = fecha);
              },
            ),
            const SizedBox(height: 10),
            Text(
              'Si lo retirás ese día, el préstamo vence el '
              '${Fechas.corta(DiasHabiles.calcularFechaVencimiento(_retiro))}.',
              style: tema.textTheme.muted,
            ),
          ],
        ),
      ),
    );
  }
}

class _Fila extends StatelessWidget {
  const _Fila({required this.etiqueta, required this.valor});

  final String etiqueta;
  final String valor;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 128,
            child: Text(etiqueta, style: tema.textTheme.muted),
          ),
          Expanded(child: Text(valor, style: tema.textTheme.small)),
        ],
      ),
    );
  }
}
