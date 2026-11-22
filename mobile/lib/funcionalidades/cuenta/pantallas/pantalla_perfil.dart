import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/notificaciones/avisos_estado.dart';
import '../../../core/notificaciones/planificador_avisos.dart';
import '../../../core/router/rutas.dart';
import '../../../core/tema/tema_app.dart';
import '../../../core/tema/tema_estado.dart';
import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/widgets/pagina.dart';
import '../../../datos/modelos/socio.dart';
import '../../acceso/estado/sesion_estado.dart';
import '../../prestamos/estado/prestamos_estado.dart';
import '../estado/panel_estado.dart';

/// Perfil del socio y estado de su sanción (RF-17).
class PantallaPerfil extends ConsumerWidget {
  const PantallaPerfil({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final sesion = ref.watch(sesionProvider);

    if (sesion == null) return const SizedBox.shrink();

    final socio = sesion.socio;

    return Pagina(
      titulo: 'Mi perfil',
      subtitulo: sesion.usuario.nombreUsuario,
      alRefrescar: ref.actualizarCuenta,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ShadCard(
            child: Row(
              children: [
                Container(
                  height: 56,
                  width: 56,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: tema.colorScheme.primary.withValues(alpha: 0.12),
                    shape: BoxShape.circle,
                  ),
                  child: Text(
                    socio.iniciales,
                    style: tema.textTheme.large.copyWith(
                      color: tema.colorScheme.primary,
                    ),
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(socio.nombreCompleto, style: tema.textTheme.large),
                      const SizedBox(height: 2),
                      Text(
                        '${socio.tipo.etiqueta} · Socio N.º ${socio.idSocio}',
                        style: tema.textTheme.muted,
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          // Estado de sanción: es el dato que define si puede operar.
          _EstadoDeLaCuenta(socio: socio),
          const SizedBox(height: 12),

          ShadCard(
            title: const Text('Mis datos'),
            child: Column(
              children: [
                const SizedBox(height: 8),
                _Fila(etiqueta: 'DNI', valor: socio.dni),
                _Fila(etiqueta: 'Correo', valor: socio.correo),
                _Fila(etiqueta: 'Teléfono', valor: socio.telefono),
                _Fila(etiqueta: 'Domicilio', valor: socio.domicilio),
                _Fila(
                  etiqueta: 'Localidad',
                  valor: '${socio.localidad}, ${socio.provincia}',
                ),
                if (socio.carrerasOMaterias case final detalle?
                    when detalle.isNotEmpty)
                  _Fila(
                    etiqueta: socio.tipo.valor == 'profesor'
                        ? 'Materias'
                        : 'Carrera',
                    valor: detalle,
                  ),
                _Fila(
                  etiqueta: 'Socio desde',
                  valor: Fechas.corta(socio.fechaAlta),
                ),
                const SizedBox(height: 4),
                Text(
                  'Para corregir cualquiera de estos datos, hay que acercarse a la '
                  'biblioteca.',
                  style: tema.textTheme.muted,
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),

          ShadCard(
            title: const Text('Preferencias'),
            child: Padding(
              padding: const EdgeInsets.only(top: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text('Tema', style: tema.textTheme.small),
                      ),
                      ShadSelect<ThemeMode>(
                        initialValue: ref.watch(temaProvider),
                        placeholder: const Text('Automático'),
                        options: const [
                          ShadOption(
                            value: ThemeMode.system,
                            child: Text('Automático'),
                          ),
                          ShadOption(
                            value: ThemeMode.light,
                            child: Text('Claro'),
                          ),
                          ShadOption(
                            value: ThemeMode.dark,
                            child: Text('Oscuro'),
                          ),
                        ],
                        selectedOptionBuilder: (context, value) =>
                            Text(_nombreTema(value)),
                        onChanged: (modo) {
                          if (modo != null) {
                            ref.read(temaProvider.notifier).cambiar(modo);
                          }
                        },
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  const _InterruptorAvisos(),
                  const SizedBox(height: 16),
                  ShadButton.outline(
                    onPressed: () => context.push(Rutas.carnet),
                    leading: const Icon(LucideIcons.qrCode, size: 16),
                    child: const Text('Mostrar mi carnet'),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 20),

          ShadButton.destructive(
            onPressed: () => ref.read(sesionProvider.notifier).cerrar(),
            leading: const Icon(LucideIcons.logOut, size: 16),
            child: const Text('Cerrar sesión'),
          ),
        ],
      ),
    );
  }

  static String _nombreTema(ThemeMode modo) => switch (modo) {
    ThemeMode.system => 'Automático',
    ThemeMode.light => 'Claro',
    ThemeMode.dark => 'Oscuro',
  };
}

/// Estado de la cuenta: suspendida, sancionada, con préstamos vencidos o al día.
///
/// Las sanciones se acumulan y al llegar al tope la cuenta queda suspendida por un
/// plazo que define la biblioteca. Mientras dura, el socio puede entrar y consultar
/// —tiene libros que devolver— pero no puede pedir, reservar ni renovar.
///
/// Un préstamo vencido también impide operar, aunque la sanción recién se aplique al
/// devolverlo: "sin sanciones" no alcanza para decir que puede pedir libros.
class _EstadoDeLaCuenta extends ConsumerWidget {
  const _EstadoDeLaCuenta({required this.socio});

  final Socio socio;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    final suspendido = socio.suspensionVigente();
    final sanciones = socio.sancionesVigentes();
    final vencidos = (ref.watch(prestamosActivosProvider).value ?? const [])
        .where((p) => p.prestamo.estaVencido())
        .length;
    final avisoVencidos = vencidos == 0
        ? ''
        : ' Además, hay ${_prestamosVencidos(vencidos)} sin devolver.';

    final (color, icono, titulo, detalle) = switch (socio) {
      _ when suspendido => (
        colores.problema,
        LucideIcons.ban,
        'Cuenta suspendida',
        'Se acumularon ${ReglasBiblioteca.sancionesParaSuspender} sanciones. '
            'Hasta el ${Fechas.corta(socio.suspendidoHasta!)} no es posible pedir, '
            'reservar ni renovar. Faltan '
            '${socio.diasDeSuspensionRestantes()} día(s).',
      ),
      _ when socio.sancionado => (
        colores.atencion,
        LucideIcons.triangleAlert,
        '$sanciones de ${ReglasBiblioteca.sancionesParaSuspender} '
            'sanciones',
        'No es posible pedir, reservar ni renovar libros. Al llegar a '
            '${ReglasBiblioteca.sancionesParaSuspender} la cuenta queda '
            'suspendida por un tiempo.$avisoVencidos',
      ),
      _ when vencidos > 0 => (
        colores.problema,
        LucideIcons.clock,
        _prestamosVencidos(vencidos),
        'Hasta devolver${vencidos == 1 ? 'lo' : 'los'} no es posible pedir, reservar ni '
            'renovar. Ya ${vencidos == 1 ? 'está' : 'están'} fuera de término: al '
            'devolver${vencidos == 1 ? 'lo' : 'los'} se registra una sanción.',
      ),
      _ => (
        colores.correcto,
        LucideIcons.circleCheck,
        'Sin sanciones',
        'Es posible pedir prestados y reservar libros con normalidad.',
      ),
    };

    return Container(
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
                    fontWeight: FontWeight.w700,
                    color: color,
                  ),
                ),
                const SizedBox(height: 2),
                Text(detalle, style: tema.textTheme.small),
                if (!suspendido && socio.sancionado) ...[
                  const SizedBox(height: 8),
                  _BarraDeSanciones(sanciones: sanciones, color: color),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  static String _prestamosVencidos(int cantidad) => cantidad == 1
      ? '1 préstamo vencido'
      : '$cantidad préstamos vencidos';
}

/// Las sanciones acumuladas, de un vistazo.
class _BarraDeSanciones extends StatelessWidget {
  const _BarraDeSanciones({required this.sanciones, required this.color});

  final int sanciones;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final tope = ReglasBiblioteca.sancionesParaSuspender;

    return Row(
      children: [
        for (var i = 0; i < tope; i++)
          Expanded(
            child: Container(
              height: 6,
              margin: EdgeInsets.only(right: i == tope - 1 ? 0 : 6),
              decoration: BoxDecoration(
                color: i < sanciones ? color : tema.colorScheme.muted,
                borderRadius: BorderRadius.circular(999),
              ),
            ),
          ),
      ],
    );
  }
}

/// Activa o desactiva los avisos de vencimiento (RF-13).
///
/// Al activarlos se pide el permiso del sistema. Si el socio lo rechaza, el
/// interruptor vuelve a su lugar y se explica que hay que habilitarlo desde los
/// ajustes de Android: la aplicación no puede concedérselo a sí misma.
class _InterruptorAvisos extends ConsumerStatefulWidget {
  const _InterruptorAvisos();

  @override
  ConsumerState<_InterruptorAvisos> createState() => _InterruptorAvisosState();
}

class _InterruptorAvisosState extends ConsumerState<_InterruptorAvisos> {
  bool _procesando = false;

  Future<void> _cambiar(bool activar) async {
    setState(() => _procesando = true);

    try {
      if (!activar) {
        await ref.read(avisosProvider.notifier).desactivar();

        return;
      }

      final concedido = await ref.read(avisosProvider.notifier).activar();

      if (!concedido && mounted) {
        ShadToaster.of(context).show(
          const ShadToast.destructive(
            title: Text('Avisos no habilitados'),
            description: Text(
              'Android no concedió el permiso de notificaciones. Se puede '
              'habilitar desde los ajustes del teléfono.',
            ),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _procesando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final activos = ref.watch(avisosProvider);

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Avisos de vencimiento', style: tema.textTheme.small),
              const SizedBox(height: 2),
              Text(
                'Aviso ${PlanificadorAvisos.diasDeAnticipacion} días '
                'antes y el día que vence cada préstamo.',
                style: tema.textTheme.muted,
              ),
            ],
          ),
        ),
        const SizedBox(width: 12),
        ShadSwitch(
          value: activos,
          enabled: !_procesando,
          onChanged: _cambiar,
        ),
      ],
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
            width: 104,
            child: Text(etiqueta, style: tema.textTheme.muted),
          ),
          Expanded(child: Text(valor, style: tema.textTheme.small)),
        ],
      ),
    );
  }
}
