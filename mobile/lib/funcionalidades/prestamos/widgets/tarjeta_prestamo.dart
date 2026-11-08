import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/reglas/dias_habiles.dart';
import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/tema/tema_app.dart';
import '../../../core/widgets/dialogo.dart';
import '../../../datos/modelos/prestamo.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/excepciones.dart';
import '../../cuenta/estado/panel_estado.dart';

/// Préstamo activo, con la acción de renovar (RF-11, RF-12, CU-06).
///
/// El botón se deshabilita y explica el motivo cuando la renovación no corresponde, en
/// lugar de dejar que el socio la intente y reciba un error.
class TarjetaPrestamo extends ConsumerStatefulWidget {
  const TarjetaPrestamo({
    required this.item,
    required this.motivoNoRenovable,
    super.key,
  });

  final PrestamoDetallado item;

  /// Motivo por el que no se puede renovar, o `null` si sí se puede.
  final String? motivoNoRenovable;

  @override
  ConsumerState<TarjetaPrestamo> createState() => _TarjetaPrestamoState();
}

class _TarjetaPrestamoState extends ConsumerState<TarjetaPrestamo> {
  bool _enviando = false;

  Future<void> _confirmarYRenovar() async {
    final nuevaFecha = ReglasBiblioteca.vencimientoAlRenovar();

    final confirmado = await showShadDialog<bool>(
      context: context,
      builder: (context) => DialogoBiblioteca(
        titulo: const Text('Renovar préstamo'),
        descripcion: Text(
          '${widget.item.libro.titulo}\n\n'
          'El nuevo vencimiento será el ${Fechas.completa(nuevaFecha)}. '
          'Un préstamo se puede renovar una sola vez.',
        ),
        acciones: [
          ShadButton.outline(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Cancelar'),
          ),
          ShadButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Renovar'),
          ),
        ],
      ),
    );

    if (confirmado != true || !mounted) return;

    setState(() => _enviando = true);

    try {
      final renovado = await ref
          .read(prestamoRepositorioProvider)
          .renovar(widget.item.prestamo.idPrestamo);

      if (!mounted) return;

      ref.refrescarCuenta();
      ShadToaster.of(context).show(
        ShadToast(
          title: const Text('Préstamo renovado'),
          description: Text(
            'Nuevo vencimiento: '
            '${Fechas.completa(renovado.prestamo.fechaVencimiento)}',
          ),
        ),
      );
    } on ReglaNegocioExcepcion catch (e) {
      if (!mounted) return;
      ShadToaster.of(context).show(
        ShadToast.destructive(
          title: const Text('No se pudo renovar'),
          description: Text(e.mensaje),
        ),
      );
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    final prestamo = widget.item.prestamo;
    final vencido = prestamo.estaVencido();
    final dias = vencido
        ? -prestamo.diasRetraso()
        : DiasHabiles.diasHastaVencimiento(prestamo.fechaVencimiento);
    final color = vencido
        ? colores.problema
        : (dias <= 2 ? colores.atencion : colores.correcto);

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: ShadCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(widget.item.libro.titulo, style: tema.textTheme.large),
            const SizedBox(height: 2),
            Text(widget.item.libro.autor, style: tema.textTheme.muted),
            const SizedBox(height: 10),
            Row(
              children: [
                Icon(LucideIcons.calendarClock, size: 15, color: color),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    vencido
                        ? 'Venció ${Fechas.relativo(dias)} '
                              '(${Fechas.corta(prestamo.fechaVencimiento)})'
                        : 'Vence ${Fechas.relativo(dias)}, el '
                              '${Fechas.conHora(prestamo.fechaVencimiento)}',
                    style: tema.textTheme.small.copyWith(color: color),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                ShadBadge.outline(
                  child: Text('Ejemplar ${widget.item.ejemplar.codigoEjemplar}'),
                ),
                if (prestamo.renovado)
                  const ShadBadge.secondary(child: Text('Ya renovado')),
              ],
            ),
            const SizedBox(height: 12),
            if (widget.motivoNoRenovable == null)
              ShadButton.outline(
                onPressed: _enviando ? null : _confirmarYRenovar,
                leading: _enviando
                    ? null
                    : const Icon(LucideIcons.refreshCw, size: 15),
                child: _enviando
                    ? const SizedBox(
                        height: 16,
                        width: 16,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Renovar préstamo'),
              )
            else
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    LucideIcons.info,
                    size: 15,
                    color: tema.colorScheme.mutedForeground,
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      widget.motivoNoRenovable!,
                      style: tema.textTheme.muted,
                    ),
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }
}

/// Préstamo ya devuelto, sin acciones.
class TarjetaPrestamoDevuelto extends StatelessWidget {
  const TarjetaPrestamoDevuelto({required this.item, super.key});

  final PrestamoDetallado item;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final prestamo = item.prestamo;
    final fueraDeTermino =
        prestamo.fechaDevolucion != null &&
        prestamo.fechaDevolucion!.isAfter(prestamo.fechaVencimiento);

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: ShadCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(item.libro.titulo, style: tema.textTheme.large),
            const SizedBox(height: 6),
            Text(
              'Retirado el ${Fechas.corta(prestamo.fechaRetiro)} · '
              'Devuelto el ${Fechas.corta(prestamo.fechaDevolucion!)}',
              style: tema.textTheme.muted,
            ),
            if (fueraDeTermino) ...[
              const SizedBox(height: 8),
              const ShadBadge.destructive(child: Text('Fuera de término')),
            ],
          ],
        ),
      ),
    );
  }
}
