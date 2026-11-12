import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/reglas/dias_habiles.dart';
import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/router/rutas.dart';
import '../../../core/tema/tema_app.dart';
import '../../../core/tema/tema_estado.dart';
import '../../../core/widgets/error_con_reintento.dart';
import '../../../core/widgets/esqueletos.dart';
import '../../../core/widgets/pagina.dart';
import '../../../datos/modelos/prestamo.dart';
import '../../acceso/estado/sesion_estado.dart';
import '../../catalogo/widgets/tarjeta_libro.dart';
import '../estado/panel_estado.dart';

/// Panel de inicio: el estado de la cuenta de una sola mirada (RF-14, CU-07).
class PantallaInicio extends ConsumerWidget {
  const PantallaInicio({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final socio = ref.watch(sesionProvider)?.socio;
    final resumen = ref.watch(resumenCuentaProvider);

    return Pagina(
      titulo: 'Hola, ${socio?.nombres.split(' ').first ?? ''}',
      subtitulo: socio == null ? null : 'Socio N.º ${socio.idSocio}',
      acciones: [
        ShadIconButton.ghost(
          icon: Icon(
            tema.brightness == Brightness.dark
                ? LucideIcons.sun
                : LucideIcons.moon,
          ),
          onPressed: () =>
              ref.read(temaProvider.notifier).alternar(tema.brightness),
        ),
        ShadIconButton.ghost(
          icon: const Icon(LucideIcons.qrCode),
          onPressed: () => context.push(Rutas.carnet),
        ),
      ],
      alRefrescar: ref.actualizarCuenta,
      child: switch (resumen) {
        AsyncData(:final value) => _Contenido(resumen: value),
        AsyncError(:final error) => ErrorConReintento(
          titulo: 'No pudimos cargar su cuenta',
          error: error,
          onReintentar: ref.refrescarCuenta,
        ),
        _ => const EsqueletoPanel(),
      },
    );
  }
}

class _Contenido extends StatelessWidget {
  const _Contenido({required this.resumen});

  final ResumenCuenta resumen;

  @override
  Widget build(BuildContext context) {
    final colores = ColoresEstado.de(context);
    final tema = ShadTheme.of(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (resumen.suspendido)
          _Aviso(
            icono: LucideIcons.ban,
            color: colores.problema,
            titulo: 'Su cuenta está suspendida',
            detalle:
                'Acumuló ${ReglasBiblioteca.sancionesParaSuspender} '
                'sanciones. Hasta el '
                '${Fechas.corta(resumen.suspendidoHasta!)} no puede pedir, '
                'reservar ni renovar.',
          )
        else if (resumen.sancionado)
          _Aviso(
            icono: LucideIcons.triangleAlert,
            color: colores.atencion,
            titulo:
                'Tiene ${resumen.sancionesAcumuladas} de '
                '${ReglasBiblioteca.sancionesParaSuspender} sanciones',
            detalle:
                'No puede pedir, reservar ni renovar libros. Al llegar a '
                '${ReglasBiblioteca.sancionesParaSuspender} la cuenta queda '
                'suspendida por un tiempo.',
          ),
        for (final item in resumen.renovacionesPendientes)
          _Aviso(
            icono: LucideIcons.clock,
            color: colores.atencion,
            titulo: 'Renovación en trámite',
            detalle:
                'Pidió renovar ${item.libro.titulo}. La biblioteca todavía '
                'no resolvió el pedido.',
          ),
        if (resumen.tieneVencidos)
          _Aviso(
            icono: LucideIcons.triangleAlert,
            color: colores.problema,
            titulo:
                '${resumen.vencidos.length} '
                'préstamo${resumen.vencidos.length == 1 ? '' : 's'} vencido'
                '${resumen.vencidos.length == 1 ? '' : 's'}',
            // La sanción se registra al devolver, así que ya no se puede evitar: lo
            // que sí depende del socio es volver a operar cuanto antes.
            detalle: resumen.vencidos.length == 1
                ? 'Mientras no lo devuelva no puede pedir, reservar ni renovar. '
                      'Al devolverlo se registra una sanción.'
                : 'Mientras no los devuelva no puede pedir, reservar ni renovar. '
                      'Al devolverlos se registra una sanción.',
          ),
        for (final atrasada in resumen.retirosAtrasados)
          _Aviso(
            icono: LucideIcons.clock,
            color: colores.atencion,
            titulo: 'Reserva sin retirar',
            detalle:
                '${atrasada.libro.titulo}: la fecha de retiro era el '
                '${Fechas.corta(atrasada.reserva.fechaInicio)}.',
          ),

        _TarjetaCupo(resumen: resumen),
        const SizedBox(height: 12),

        if (resumen.proximoAVencer case final proximo?) ...[
          _TarjetaProximoVencimiento(proximo: proximo),
          const SizedBox(height: 12),
        ],

        if (resumen.reservasPendientes.isNotEmpty) ...[
          _TarjetaReservasPendientes(resumen: resumen),
          const SizedBox(height: 12),
        ],

        const SizedBox(height: 8),
        Row(
          children: [
            Expanded(
              child: Text('Novedades del catálogo', style: tema.textTheme.h4),
            ),
            ShadButton.link(
              onPressed: () => context.go(Rutas.catalogo),
              child: const Text('Ver todo'),
            ),
          ],
        ),
        const SizedBox(height: 8),
        if (resumen.novedades.isEmpty)
          Text(
            'No ingresaron libros nuevos en los últimos días.',
            style: tema.textTheme.muted,
          ),
        for (final libro in resumen.novedades.take(3))
          TarjetaLibro(
            libro: libro,
            onTap: () => context.push(Rutas.detalleLibro(libro.idLibro)),
          ),
      ],
    );
  }
}

/// Cupo de préstamos usado, con una barra que lo hace evidente sin leer el número.
class _TarjetaCupo extends StatelessWidget {
  const _TarjetaCupo({required this.resumen});

  final ResumenCuenta resumen;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);
    final color = resumen.cupoLleno ? colores.atencion : colores.correcto;

    return ShadCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text('Libros en su poder', style: tema.textTheme.large),
              ),
              Text(
                '${resumen.cupoUsado} de ${resumen.cupoTotal}',
                style: tema.textTheme.large.copyWith(color: color),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              for (var i = 0; i < resumen.cupoTotal; i++)
                Expanded(
                  child: Container(
                    height: 6,
                    margin: EdgeInsets.only(
                      right: i == resumen.cupoTotal - 1 ? 0 : 6,
                    ),
                    decoration: BoxDecoration(
                      color: i < resumen.cupoUsado
                          ? color
                          : tema.colorScheme.muted,
                      borderRadius: BorderRadius.circular(999),
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            resumen.cupoLleno
                ? 'Alcanzó el límite. Devuelva un libro para pedir otro.'
                : 'Puede pedir ${resumen.cupoTotal - resumen.cupoUsado} libro'
                      '${resumen.cupoTotal - resumen.cupoUsado == 1 ? '' : 's'} más.',
            style: tema.textTheme.muted,
          ),
        ],
      ),
    );
  }
}

class _TarjetaProximoVencimiento extends StatelessWidget {
  const _TarjetaProximoVencimiento({required this.proximo});

  final PrestamoDetallado proximo;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    final prestamo = proximo.prestamo;
    final vencido = prestamo.estaVencido();
    final dias = vencido
        ? -prestamo.diasRetraso()
        : DiasHabiles.diasHastaVencimiento(prestamo.fechaVencimiento);

    final color = vencido
        ? colores.problema
        : (dias <= 2 ? colores.atencion : colores.correcto);

    return ShadCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Próximo vencimiento', style: tema.textTheme.muted),
          const SizedBox(height: 6),
          Text(proximo.libro.titulo, style: tema.textTheme.large),
          const SizedBox(height: 8),
          Row(
            children: [
              Icon(LucideIcons.calendarClock, size: 16, color: color),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  'Vence ${Fechas.relativo(dias)}, el '
                  '${Fechas.conHora(prestamo.fechaVencimiento)}',
                  style: tema.textTheme.small.copyWith(color: color),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          ShadButton.outline(
            onPressed: () => context.go(Rutas.prestamos),
            child: const Text('Ver mis préstamos'),
          ),
        ],
      ),
    );
  }
}

class _TarjetaReservasPendientes extends StatelessWidget {
  const _TarjetaReservasPendientes({required this.resumen});

  final ResumenCuenta resumen;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    return ShadCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Para retirar', style: tema.textTheme.muted),
          const SizedBox(height: 6),
          for (final item in resumen.reservasPendientes) ...[
            Text(item.libro.titulo, style: tema.textTheme.large),
            const SizedBox(height: 4),
            Builder(
              builder: (context) {
                final dias = item.reserva.diasParaRetirar();
                final color = dias < 0
                    ? colores.problema
                    : (dias <= 1 ? colores.atencion : colores.correcto);

                return Text(
                  dias < 0
                      ? 'La fecha de retiro pasó ${Fechas.relativo(dias)}'
                      : 'Retírelo ${Fechas.relativo(dias)}, el '
                            '${Fechas.corta(item.reserva.fechaInicio)}',
                  style: tema.textTheme.small.copyWith(color: color),
                );
              },
            ),
            const SizedBox(height: 10),
          ],
          ShadButton.outline(
            onPressed: () => context.go(Rutas.reservas),
            child: const Text('Ver mis reservas'),
          ),
        ],
      ),
    );
  }
}

class _Aviso extends StatelessWidget {
  const _Aviso({
    required this.icono,
    required this.color,
    required this.titulo,
    required this.detalle,
  });

  final IconData icono;
  final Color color;
  final String titulo;
  final String detalle;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: colores.fondoDe(color),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.35)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icono, size: 18, color: color),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  titulo,
                  style: tema.textTheme.small.copyWith(
                    color: color,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 2),
                Text(detalle, style: tema.textTheme.small),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

