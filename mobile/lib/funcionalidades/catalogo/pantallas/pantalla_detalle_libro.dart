import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/reglas/dias_habiles.dart';
import '../../../core/reglas/reglas_biblioteca.dart';
import '../../../core/router/rutas.dart';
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

/// Detalle de un libro (RF-05, RF-07, CU-03, CU-04).
///
/// La ficha es pública. La circulación y la reserva son sólo para socios: el visitante
/// ve si hay algún ejemplar disponible y una invitación a ingresar.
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
                  onPressed: () => context.canPop()
                      ? context.pop()
                      : context.go(Rutas.catalogo),
                ),
                Expanded(
                  child: Text('Detalle del libro', style: tema.textTheme.muted),
                ),
              ],
            ),
          ),
          Expanded(
            child: switch (libro) {
              AsyncData(:final value) => _Contenido(libro: value),
              AsyncError(:final error) => Padding(
                padding: const EdgeInsets.all(20),
                child: _ErrorDelLibro(
                  error: error,
                  onReintentar: () => ref.invalidate(libroProvider(idLibro)),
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

/// Un libro inexistente o dado de baja no tiene reintento: no va a aparecer.
class _ErrorDelLibro extends StatelessWidget {
  const _ErrorDelLibro({required this.error, required this.onReintentar});

  final Object error;
  final VoidCallback onReintentar;

  @override
  Widget build(BuildContext context) {
    if (error is NoEncontradoExcepcion) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const ShadAlert(
            icon: Icon(LucideIcons.bookX),
            title: Text('Este libro ya no está en el catálogo'),
            description: Text('Puede que lo hayan dado de baja.'),
          ),
          const SizedBox(height: 12),
          ShadButton.outline(
            onPressed: () => context.go(Rutas.catalogo),
            child: const Text('Volver al catálogo'),
          ),
        ],
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ShadAlert.destructive(
          icon: Icon(
            error is SinConexionExcepcion
                ? LucideIcons.wifiOff
                : LucideIcons.circleAlert,
          ),
          title: const Text('No pudimos cargar el libro'),
          description: Text(mensajeDeError(error)),
        ),
        const SizedBox(height: 12),
        ShadButton.outline(
          leading: const Icon(LucideIcons.refreshCw, size: 15),
          onPressed: onReintentar,
          child: const Text('Reintentar'),
        ),
      ],
    );
  }
}

class _Contenido extends ConsumerWidget {
  const _Contenido({required this.libro});

  final Libro libro;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final haySesion = ref.watch(sesionProvider) != null;

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 32),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              PortadaLibro(url: libro.portadaUrl, ancho: 96),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (libro.esNovedad || libro.destacado)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: InsigniasCatalogo(libro: libro),
                      ),
                    Text(libro.titulo, style: tema.textTheme.h3),
                    const SizedBox(height: 4),
                    Text(libro.autor, style: tema.textTheme.lead),
                  ],
                ),
              ),
            ],
          ),
          if (libro.descripcion case final descripcion?) ...[
            const SizedBox(height: 16),
            Text(descripcion, style: tema.textTheme.p),
          ],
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
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),

          if (haySesion)
            _Circulacion(libro: libro)
          else
            _InvitacionAIngresar(libro: libro),
        ],
      ),
    );
  }
}

/// Lo que ve un visitante en lugar de la circulación y la reserva.
class _InvitacionAIngresar extends StatelessWidget {
  const _InvitacionAIngresar({required this.libro});

  final Libro libro;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      Align(
        alignment: Alignment.centerLeft,
        child: InsigniaDisponibilidad(libro: libro),
      ),
      const SizedBox(height: 12),
      ShadAlert(
        icon: const Icon(LucideIcons.lock),
        title: const Text('Ingresá para reservar'),
        description: const Text(
          'Con tu cuenta de socio vas a ver los ejemplares disponibles, cuándo '
          'vuelve el próximo y vas a poder reservarlo.',
        ),
      ),
      const SizedBox(height: 12),
      ShadButton(
        leading: const Icon(LucideIcons.logIn, size: 16),
        // Después de ingresar vuelve a este mismo libro.
        onPressed: () => context.go(
          Rutas.ingresoVolviendoA(Rutas.detalleLibro(libro.idLibro)),
        ),
        child: const Text('Ingresar'),
      ),
    ],
  );
}

/// Ejemplares, próxima devolución y reserva: sólo con sesión.
class _Circulacion extends ConsumerWidget {
  const _Circulacion({required this.libro});

  final Libro libro;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final circulacion = ref.watch(circulacionProvider(libro.idLibro));

    return switch (circulacion) {
      AsyncData(:final value) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ShadCard(
            title: const Text('Disponibilidad'),
            child: Padding(
              padding: const EdgeInsets.only(top: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  InsigniaDisponibilidad(libro: libro, circulacion: value),
                  const SizedBox(height: 12),
                  _Fila(
                    etiqueta: 'Ejemplares',
                    valor:
                        '${value.ejemplaresDisponibles} disponibles de '
                        '${value.totalEjemplares}',
                  ),
                  if (value.proximaDevolucion case final fecha?)
                    _Fila(
                      etiqueta: 'Próxima devolución',
                      valor: Fechas.corta(fecha),
                    ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          _BloqueReserva(libro: libro, circulacion: value),
        ],
      ),
      AsyncError(:final error) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ShadAlert.destructive(
            icon: const Icon(LucideIcons.circleAlert),
            title: const Text('No pudimos consultar los ejemplares'),
            description: Text(mensajeDeError(error)),
          ),
          const SizedBox(height: 10),
          ShadButton.outline(
            leading: const Icon(LucideIcons.refreshCw, size: 15),
            onPressed: () => ref.invalidate(circulacionProvider(libro.idLibro)),
            child: const Text('Reintentar'),
          ),
        ],
      ),
      _ => const Padding(
        padding: EdgeInsets.symmetric(vertical: 16),
        child: Center(child: CircularProgressIndicator()),
      ),
    };
  }
}

/// Decide si se puede reservar y, si no, explica por qué.
class _BloqueReserva extends ConsumerWidget {
  const _BloqueReserva({required this.libro, required this.circulacion});

  final Libro libro;
  final Circulacion circulacion;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final colores = ColoresEstado.de(context);

    final socio = ref.watch(sesionProvider)?.socio;
    final ejemplares = circulacion.ejemplares;
    final prestamos = ref.watch(prestamosActivosProvider).value;
    final reservas = ref.watch(reservasPendientesProvider).value;

    if (socio == null || prestamos == null || reservas == null) {
      return const Center(child: CircularProgressIndicator());
    }

    if (ejemplares.isEmpty) {
      return ShadAlert(
        icon: const Icon(LucideIcons.info),
        title: const Text('Sin ejemplares disponibles'),
        description: Text(
          circulacion.proximaDevolucion == null
              ? 'Por ahora no hay ninguna copia libre de este libro.'
              : 'El próximo ejemplar se devuelve el '
                    '${Fechas.corta(circulacion.proximaDevolucion!)}. '
                    'Volvé a consultar después de esa fecha.',
        ),
      );
    }

    final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
      socio: socio,
      ejemplar: ejemplares.first,
      idLibro: libro.idLibro,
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
      onPressed: () => _abrirDialogo(context, ejemplares),
      leading: const Icon(LucideIcons.bookmark, size: 16),
      child: const Text('Reservar un ejemplar'),
    );
  }

  Future<void> _abrirDialogo(
    BuildContext context,
    List<Ejemplar> ejemplares,
  ) async {
    await showShadDialog<void>(
      context: context,
      builder: (context) => _DialogoReserva(
        libro: libro,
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
      // El ejemplar pudo ocuparse entre que se abrió el diálogo y se confirmó: se
      // vuelve a consultar la circulación para que el detalle muestre lo vigente.
      ref.invalidate(circulacionProvider(widget.libro.idLibro));
      if (mounted) setState(() => _error = e.mensaje);
    } catch (e) {
      if (mounted) setState(() => _error = mensajeDeError(e));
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
