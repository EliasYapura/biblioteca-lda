import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/router/rutas.dart';
import '../../../core/widgets/error_con_reintento.dart';
import '../../../core/widgets/esqueletos.dart';
import '../../../core/widgets/pagina.dart';
import '../../../datos/modelos/libro.dart';
import '../../../datos/repositorios/catalogo_repositorio.dart';
import '../../../datos/repositorios/excepciones.dart';
import '../../acceso/estado/sesion_estado.dart';
import '../estado/catalogo_estado.dart';
import '../widgets/tarjeta_libro.dart';

/// Catálogo con búsqueda, filtros, orden y paginado (RF-03, RF-04, RF-06, CU-03).
///
/// Se puede usar sin sesión. La búsqueda, el filtrado, el orden y el paginado se
/// resuelven en la capa de datos —en el servidor, cuando la aplicación usa la API—: acá
/// sólo se actualizan los filtros y se dibuja lo que llega.
class PantallaCatalogo extends ConsumerStatefulWidget {
  const PantallaCatalogo({super.key});

  /// Distancia al final de la lista a partir de la cual se pide la página siguiente.
  static const double margenParaCargarMas = 600;

  @override
  ConsumerState<PantallaCatalogo> createState() => _PantallaCatalogoState();
}

class _PantallaCatalogoState extends ConsumerState<PantallaCatalogo> {
  late final _controlador = TextEditingController(
    text: ref.read(filtrosProvider).texto,
  );
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _controlador.dispose();
    super.dispose();
  }

  /// Espera a que se deje de tipear antes de buscar, para no lanzar una consulta por
  /// cada tecla.
  void _alEscribir(String texto) {
    _debounce?.cancel();
    _debounce = Timer(
      const Duration(milliseconds: 350),
      () => ref.read(filtrosProvider.notifier).buscar(texto),
    );
  }

  /// Vuelve el catálogo a su estado inicial, incluido el campo de búsqueda.
  void _limpiarTodo() {
    _debounce?.cancel();
    _controlador.clear();
    ref.read(filtrosProvider.notifier).limpiar();
    setState(() {});
  }

  bool _alDesplazar(ScrollNotification aviso) {
    if (aviso.metrics.axis == Axis.vertical &&
        aviso.metrics.extentAfter < PantallaCatalogo.margenParaCargarMas) {
      ref.read(catalogoProvider.notifier).cargarMas();
    }

    return false;
  }

  @override
  Widget build(BuildContext context) {
    final filtros = ref.watch(filtrosProvider);
    final resultados = ref.watch(catalogoProvider);
    final haySesion = ref.watch(sesionProvider) != null;

    return NotificationListener<ScrollNotification>(
      onNotification: _alDesplazar,
      child: Pagina(
        titulo: 'Catálogo',
        subtitulo: 'Buscar por título, autor o ISBN',
        acciones: [
          if (!haySesion)
            ShadButton(
              size: ShadButtonSize.sm,
              leading: const Icon(LucideIcons.logIn, size: 15),
              onPressed: () => context.go(Rutas.ingreso),
              child: const Text('Ingresar'),
            ),
        ],
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (!haySesion && ref.watch(sesionSinVerificarProvider))
              const _SesionSinVerificar(),
            ShadInput(
              controller: _controlador,
              placeholder: const Text('Buscar en el catálogo'),
              leading: const Icon(LucideIcons.search, size: 16),
              trailing: _controlador.text.isEmpty
                  ? null
                  : ShadIconButton.ghost(
                      icon: const Icon(LucideIcons.x, size: 14),
                      width: 22,
                      height: 22,
                      padding: EdgeInsets.zero,
                      onPressed: () {
                        _controlador.clear();
                        ref.read(filtrosProvider.notifier).buscar('');
                        setState(() {});
                      },
                    ),
              onChanged: (texto) {
                _alEscribir(texto);
                setState(() {});
              },
            ),
            const SizedBox(height: 12),
            _Filtros(filtros: filtros, onLimpiar: _limpiarTodo),
            const SizedBox(height: 16),

            switch (resultados) {
              AsyncData(:final value) when value.libros.isEmpty => EstadoVacio(
                icono: LucideIcons.search,
                titulo: 'Sin resultados',
                detalle: filtros.estaVacio
                    ? 'El catálogo está vacío.'
                    : 'Probar con otro término o quitar algún filtro.',
              ),
              AsyncData(:final value) => _Resultados(
                estado: value,
                filtros: filtros,
              ),
              AsyncError(:final error) => ErrorConReintento(
                titulo: 'No se pudo cargar el catálogo',
                error: error,
                onReintentar: () => ref.invalidate(catalogoProvider),
              ),
              _ => const EsqueletoListaLibros(),
            },
          ],
        ),
      ),
    );
  }
}

/// Lista de libros cargados, en una o más columnas según el ancho disponible.
class _Resultados extends ConsumerWidget {
  const _Resultados({required this.estado, required this.filtros});

  final EstadoCatalogo estado;
  final FiltrosCatalogo filtros;

  /// Ancho a partir del cual las tarjetas se reparten en columnas, como en una tableta
  /// o un teléfono apaisado.
  static const double anchoPorColumna = 360;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);

    return LayoutBuilder(
      builder: (context, restricciones) {
        final columnas = (restricciones.maxWidth / anchoPorColumna)
            .floor()
            .clamp(1, 3);

        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text(
                _resumen(estado, filtros),
                style: tema.textTheme.muted,
              ),
            ),
            for (var i = 0; i < estado.libros.length; i += columnas)
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  for (var c = 0; c < columnas; c++) ...[
                    if (c > 0) const SizedBox(width: 10),
                    Expanded(
                      child: i + c < estado.libros.length
                          ? _tarjeta(context, estado.libros[i + c])
                          : const SizedBox.shrink(),
                    ),
                  ],
                ],
              ),
            _PieDeLista(estado: estado),
          ],
        );
      },
    );
  }

  Widget _tarjeta(BuildContext context, Libro libro) => TarjetaLibro(
    libro: libro,
    circulacion: estado.circulacion[libro.idLibro],
    onTap: () => context.push(Rutas.detalleLibro(libro.idLibro)),
  );

  static String _resumen(EstadoCatalogo estado, FiltrosCatalogo filtros) {
    final cantidad =
        '${estado.total} libro${estado.total == 1 ? '' : 's'}';

    return filtros.soloNovedades
        ? '$cantidad ingresados en los últimos ${estado.diasNovedad} días'
        : cantidad;
  }
}

/// Final de la lista: la carga de la página siguiente, su error o el aviso de que no
/// hay más. El botón existe además de la carga automática al desplazarse, para quien
/// navega con lector de pantalla o cuando la primera página no llena la pantalla.
/// La aplicación abrió sin conexión con una sesión guardada: no se pudo verificar, así
/// que se muestra el catálogo como a un visitante, pero se ofrece recuperarla sin
/// volver a escribir la contraseña.
class _SesionSinVerificar extends ConsumerStatefulWidget {
  const _SesionSinVerificar();

  @override
  ConsumerState<_SesionSinVerificar> createState() =>
      _SesionSinVerificarState();
}

class _SesionSinVerificarState extends ConsumerState<_SesionSinVerificar> {
  bool _recuperando = false;

  Future<void> _recuperar() async {
    setState(() => _recuperando = true);

    try {
      final recuperada = await ref
          .read(sesionProvider.notifier)
          .reintentarRestaurar();

      // Recuperada, la guarda de rutas ya muestra la navegación completa y este aviso
      // desaparece. Si ya no valía, el ingreso explica que venció.
      if (!recuperada && mounted) context.go(Rutas.ingreso);
    } catch (e) {
      if (!mounted) return;
      ShadToaster.of(context).show(
        ShadToast.destructive(
          title: Text(tituloDeError(e, 'No se pudo recuperar la sesión')),
          description: Text(mensajeDeError(e)),
        ),
      );
    } finally {
      if (mounted) setState(() => _recuperando = false);
    }
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: ShadAlert(
      icon: const Icon(LucideIcons.cloudOff),
      title: const Text('La sesión sigue guardada'),
      description: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'No se pudo verificar porque no había conexión. Cuando haya conexión, '
            'se puede recuperar sin ingresar de nuevo.',
          ),
          const SizedBox(height: 8),
          ShadButton.outline(
            size: ShadButtonSize.sm,
            onPressed: _recuperando ? null : _recuperar,
            leading: _recuperando
                ? const SizedBox.square(
                    dimension: 14,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(LucideIcons.refreshCw, size: 15),
            child: const Text('Recuperar sesión'),
          ),
        ],
      ),
    ),
  );
}

class _PieDeLista extends ConsumerWidget {
  const _PieDeLista({required this.estado});

  final EstadoCatalogo estado;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final notificador = ref.read(catalogoProvider.notifier);

    if (estado.cargandoMas) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 16),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    if (estado.errorAlCargarMas case final error?) {
      return Padding(
        padding: const EdgeInsets.only(top: 8),
        child: ErrorConReintento(
          titulo: 'No se pudieron cargar más libros',
          error: error,
          onReintentar: notificador.cargarMas,
        ),
      );
    }

    if (estado.hayMas) {
      return Padding(
        padding: const EdgeInsets.only(top: 4),
        child: ShadButton.outline(
          onPressed: notificador.cargarMas,
          child: const Text('Cargar más libros'),
        ),
      );
    }

    if (estado.pagina > 1) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Text(
          'No hay más resultados.',
          style: tema.textTheme.muted,
          textAlign: TextAlign.center,
        ),
      );
    }

    return const SizedBox.shrink();
  }
}

class _Filtros extends ConsumerWidget {
  const _Filtros({required this.filtros, required this.onLimpiar});

  final FiltrosCatalogo filtros;
  final VoidCallback onLimpiar;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final disciplinas = ref.watch(disciplinasProvider).value ?? const [];
    final editoriales = ref.watch(editorialesProvider).value ?? const [];
    final notificador = ref.read(filtrosProvider.notifier);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            Expanded(
              child: ShadSelect<String>(
                placeholder: const Text('Disciplina'),
                initialValue: filtros.disciplina,
                options: [
                  const ShadOption(value: '', child: Text('Todas')),
                  for (final disciplina in disciplinas)
                    ShadOption(value: disciplina, child: Text(disciplina)),
                ],
                selectedOptionBuilder: (context, value) =>
                    Text(value.isEmpty ? 'Disciplina' : value),
                onChanged: (valor) => notificador.porDisciplina(
                  valor == null || valor.isEmpty ? null : valor,
                ),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: ShadSelect<String>(
                placeholder: const Text('Editorial'),
                initialValue: filtros.editorial,
                options: [
                  const ShadOption(value: '', child: Text('Todas')),
                  for (final editorial in editoriales)
                    ShadOption(value: editorial, child: Text(editorial)),
                ],
                selectedOptionBuilder: (context, value) =>
                    Text(value.isEmpty ? 'Editorial' : value),
                onChanged: (valor) => notificador.porEditorial(
                  valor == null || valor.isEmpty ? null : valor,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        ShadSelect<OrdenCatalogo>(
          initialValue: filtros.orden,
          options: [
            for (final orden in OrdenCatalogo.values)
              ShadOption(value: orden, child: Text(orden.etiqueta)),
          ],
          selectedOptionBuilder: (context, orden) => Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(LucideIcons.arrowDownUp, size: 14),
              const SizedBox(width: 6),
              Flexible(child: Text('Orden: ${orden.etiqueta}')),
            ],
          ),
          onChanged: (orden) {
            if (orden != null) notificador.ordenar(orden);
          },
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            _Conmutador(
              etiqueta: 'Disponibles',
              activo: filtros.soloDisponibles,
              onCambio: notificador.soloDisponibles,
            ),
            _Conmutador(
              etiqueta: 'Novedades',
              activo: filtros.soloNovedades,
              onCambio: notificador.soloNovedades,
            ),
            _Conmutador(
              etiqueta: 'Destacados',
              activo: filtros.soloDestacados,
              onCambio: notificador.soloDestacados,
            ),
            if (!filtros.estaVacio)
              ShadButton.link(
                onPressed: onLimpiar,
                child: const Text('Limpiar'),
              ),
          ],
        ),
      ],
    );
  }
}

/// Filtro que se prende y se apaga con un toque.
class _Conmutador extends StatelessWidget {
  const _Conmutador({
    required this.etiqueta,
    required this.activo,
    required this.onCambio,
  });

  final String etiqueta;
  final bool activo;
  final ValueChanged<bool> onCambio;

  @override
  Widget build(BuildContext context) => Semantics(
    toggled: activo,
    child: activo
        ? ShadButton.secondary(
            size: ShadButtonSize.sm,
            leading: const Icon(LucideIcons.check, size: 14),
            onPressed: () => onCambio(false),
            child: Text(etiqueta),
          )
        : ShadButton.outline(
            size: ShadButtonSize.sm,
            onPressed: () => onCambio(true),
            child: Text(etiqueta),
          ),
  );
}
