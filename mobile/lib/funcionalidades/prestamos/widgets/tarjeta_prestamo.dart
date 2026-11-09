import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/reglas/dias_habiles.dart';
import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/tema/tema_app.dart';
import '../../../core/widgets/dialogo.dart';
import '../../../core/widgets/error_con_reintento.dart';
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

  Future<void> _confirmarYSolicitar() async {
    final nuevaFecha = ReglasBiblioteca.vencimientoAlRenovar();

    final confirmado = await showShadDialog<bool>(
      context: context,
      builder: (context) => DialogoBiblioteca(
        titulo: const Text('Solicitar renovación'),
        descripcion: Text(
          '${widget.item.libro.titulo}\n\n'
          'La biblioteca tiene que aprobar la renovación: el préstamo no cambia '
          'hasta que la resuelvan. Si la aprueban hoy, el nuevo vencimiento '
          'sería el ${Fechas.completa(nuevaFecha)}.\n\n'
          'Un préstamo se puede renovar una sola vez.',
        ),
        acciones: [
          ShadButton.outline(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Cancelar'),
          ),
          ShadButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Solicitar'),
          ),
        ],
      ),
    );

    if (confirmado != true || !mounted) return;

    setState(() => _enviando = true);

    try {
      await ref
          .read(prestamoRepositorioProvider)
          .solicitarRenovacion(widget.item.prestamo.idPrestamo);

      if (!mounted) return;

      ref.refrescarCuenta();
      ShadToaster.of(context).show(
        const ShadToast(
          title: Text('Solicitud enviada'),
          description: Text(
            'La biblioteca la va a revisar. Vas a ver la respuesta acá mismo.',
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;

      // El servidor tiene la última palabra: si rechazó el pedido, el préstamo cambió
      // desde que se cargó la lista —lo renovaron en el mostrador, o el socio quedó
      // sancionado—, y se vuelve a consultar para mostrar lo vigente.
      if (e is ReglaNegocioExcepcion || e is NoEncontradoExcepcion) {
        ref.refrescarCuenta();
      }

      ShadToaster.of(context).show(
        ShadToast.destructive(
          title: Text(tituloDeError(e, 'No se pudo solicitar')),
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
                if (widget.item.tieneSolicitudPendiente)
                  const ShadBadge(child: Text('Renovación solicitada')),
              ],
            ),

            // Respuesta de la biblioteca a un pedido ya resuelto.
            if (widget.item.solicitud case final solicitud?
                when solicitud.fueRechazada &&
                    (solicitud.motivoResolucion?.isNotEmpty ?? false)) ...[
              const SizedBox(height: 10),
              _RespuestaBiblioteca(motivo: solicitud.motivoResolucion!),
            ],

            const SizedBox(height: 12),
            if (widget.motivoNoRenovable == null)
              ShadButton.outline(
                onPressed: _enviando ? null : _confirmarYSolicitar,
                leading: _enviando
                    ? null
                    : const Icon(LucideIcons.refreshCw, size: 15),
                child: _enviando
                    ? const SizedBox(
                        height: 16,
                        width: 16,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    // Flexible: con la letra del sistema agrandada, el texto se
                    // recorta en lugar de desbordar el botón.
                    : const Flexible(
                        child: Text(
                          'Solicitar renovación',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
              )
            else
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    widget.item.tieneSolicitudPendiente
                        ? LucideIcons.clock
                        : LucideIcons.info,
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

/// Motivo con el que la biblioteca rechazó una renovación.
///
/// Se muestra en la tarjeta del préstamo y no en una pantalla aparte: la respuesta sólo
/// tiene sentido al lado del libro al que corresponde.
class _RespuestaBiblioteca extends StatelessWidget {
  const _RespuestaBiblioteca({required this.motivo});

  final String motivo;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: colores.fondoDe(colores.problema),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(LucideIcons.circleAlert, size: 15, color: colores.problema),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Renovación rechazada',
                  style: tema.textTheme.small.copyWith(
                    color: colores.problema,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 2),
                Text(motivo, style: tema.textTheme.small),
              ],
            ),
          ),
        ],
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
