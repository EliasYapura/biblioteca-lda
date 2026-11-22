import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/tema/tema_app.dart';
import '../../../core/widgets/dialogo.dart';
import '../../../core/widgets/error_con_reintento.dart';
import '../../../datos/modelos/reserva.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/excepciones.dart';
import '../../cuenta/estado/panel_estado.dart';

/// Reserva pendiente, con la cuenta regresiva de retiro (RF-10) y la cancelación
/// (RF-09, CU-05).
class TarjetaReserva extends ConsumerStatefulWidget {
  const TarjetaReserva({required this.item, super.key});

  final ReservaDetallada item;

  @override
  ConsumerState<TarjetaReserva> createState() => _TarjetaReservaState();
}

class _TarjetaReservaState extends ConsumerState<TarjetaReserva> {
  bool _enviando = false;

  Future<void> _cancelar() async {
    final formulario = GlobalKey<ShadFormState>();

    final motivo = await showShadDialog<String>(
      context: context,
      builder: (context) => DialogoBiblioteca(
        titulo: const Text('Cancelar reserva'),
        descripcion: Text(
          '${widget.item.libro.titulo}\n\n'
          'El ejemplar vuelve a quedar disponible para otro socio.',
        ),
        acciones: [
          ShadButton.outline(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Volver'),
          ),
          ShadButton.destructive(
            onPressed: () {
              if (!formulario.currentState!.saveAndValidate()) return;
              Navigator.of(context).pop(
                (formulario.currentState!.value['motivo'] as String).trim(),
              );
            },
            child: const Text('Cancelar reserva'),
          ),
        ],
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 12),
          child: ShadForm(
            key: formulario,
            child: ShadInputFormField(
              id: 'motivo',
              label: const Text('Motivo'),
              placeholder: const Text('Por qué ya no se necesita'),
              maxLines: 2,
              validator: (valor) {
                final motivo = valor.trim();
                if (motivo.isEmpty) return 'El motivo es obligatorio.';
                if (motivo.length < 5) return 'El motivo es demasiado corto.';

                return null;
              },
            ),
          ),
        ),
      ),
    );

    if (motivo == null || !mounted) return;

    setState(() => _enviando = true);

    try {
      await ref
          .read(reservaRepositorioProvider)
          .cancelar(widget.item.reserva.idReserva, motivo);

      if (!mounted) return;

      ref.refrescarCuenta();
      ShadToaster.of(context).show(
        const ShadToast(
          title: Text('Reserva cancelada'),
          description: Text('El ejemplar quedó disponible nuevamente.'),
        ),
      );
    } catch (e) {
      if (!mounted) return;

      // Si el servidor la rechazó, la reserva cambió desde que se cargó la lista —por
      // ejemplo, ya se retiró en el mostrador—, y se vuelve a consultar.
      if (e is ReglaNegocioExcepcion || e is NoEncontradoExcepcion) {
        ref.refrescarCuenta();
      }

      ShadToaster.of(context).show(
        ShadToast.destructive(
          title: Text(tituloDeError(e, 'No se pudo cancelar')),
          description: Text(mensajeDeError(e)),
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

    final reserva = widget.item.reserva;
    final dias = reserva.diasParaRetirar();
    final color = dias < 0
        ? colores.problema
        : (dias <= 1 ? colores.atencion : colores.correcto);

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: ShadCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(widget.item.libro.titulo, style: tema.textTheme.large),
            const SizedBox(height: 2),
            Text(widget.item.libro.autor, style: tema.textTheme.muted),
            const SizedBox(height: 12),

            // Cuenta regresiva de retiro: es el dato que evita que la reserva se
            // pierda por no pasar a buscar el libro.
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: colores.fondoDe(color),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  Icon(LucideIcons.clock, size: 16, color: color),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          dias < 0
                              ? 'Había que retirarlo ${Fechas.relativo(dias)}'
                              : 'Retirar ${Fechas.relativo(dias)}',
                          style: tema.textTheme.small.copyWith(
                            color: color,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        Text(
                          'Fecha de retiro: '
                          '${Fechas.corta(reserva.fechaInicio)}',
                          style: tema.textTheme.muted,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            Text(
              'Si se retira en término, el préstamo vence el '
              '${Fechas.corta(reserva.vencimientoSiRetira)}.',
              style: tema.textTheme.muted,
            ),
            const SizedBox(height: 8),
            ShadBadge.outline(
              child: Text('Ejemplar ${widget.item.ejemplar.codigoEjemplar}'),
            ),
            const SizedBox(height: 12),
            ShadButton.outline(
              onPressed: _enviando ? null : _cancelar,
              leading: _enviando ? null : const Icon(LucideIcons.x, size: 15),
              child: _enviando
                  ? const SizedBox(
                      height: 16,
                      width: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Text('Cancelar reserva'),
            ),
          ],
        ),
      ),
    );
  }
}

/// Reserva ya retirada o cancelada, sin acciones.
class TarjetaReservaCerrada extends StatelessWidget {
  const TarjetaReservaCerrada({required this.item, super.key});

  final ReservaDetallada item;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final reserva = item.reserva;

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: ShadCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(item.libro.titulo, style: tema.textTheme.large),
            const SizedBox(height: 8),
            if (reserva.estado == EstadoReserva.cancelada)
              const ShadBadge.secondary(child: Text('Cancelada'))
            else
              const ShadBadge.outline(child: Text('Retirada')),
            const SizedBox(height: 8),
            Text(
              'Reservada el ${Fechas.corta(reserva.fechaCreacion)}',
              style: tema.textTheme.muted,
            ),
            if (reserva.motivoCancelacion case final motivo?
                when motivo.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text('Motivo: $motivo', style: tema.textTheme.muted),
            ],
          ],
        ),
      ),
    );
  }
}
