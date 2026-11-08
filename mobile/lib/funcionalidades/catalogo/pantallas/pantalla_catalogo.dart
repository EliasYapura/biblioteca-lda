import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/router/rutas.dart';
import '../../../core/widgets/esqueletos.dart';
import '../../../core/widgets/pagina.dart';
import '../../../datos/repositorios/catalogo_repositorio.dart';
import '../estado/catalogo_estado.dart';
import '../widgets/tarjeta_libro.dart';

/// Catálogo con búsqueda y filtros (RF-03, RF-04, CU-03).
///
/// La búsqueda y el filtrado se resuelven en la capa de datos, no en la pantalla: acá
/// sólo se actualizan los filtros y se dibuja lo que el repositorio devuelve. Cuando en
/// la Etapa 3 la búsqueda la haga el servidor, esta pantalla no cambia.
class PantallaCatalogo extends ConsumerStatefulWidget {
  const PantallaCatalogo({super.key});

  @override
  ConsumerState<PantallaCatalogo> createState() => _PantallaCatalogoState();
}

class _PantallaCatalogoState extends ConsumerState<PantallaCatalogo> {
  final _controlador = TextEditingController();
  Timer? _debounce;

  @override
  void dispose() {
    _debounce?.cancel();
    _controlador.dispose();
    super.dispose();
  }

  /// Espera a que el socio deje de tipear antes de buscar, para no lanzar una consulta
  /// por cada tecla.
  void _alEscribir(String texto) {
    _debounce?.cancel();
    _debounce = Timer(
      const Duration(milliseconds: 300),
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

  @override
  Widget build(BuildContext context) {
    final filtros = ref.watch(filtrosProvider);
    final resultados = ref.watch(catalogoProvider);

    return Pagina(
      titulo: 'Catálogo',
      subtitulo: 'Buscá por título, autor o ISBN',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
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
            AsyncData(:final value) when value.isEmpty => EstadoVacio(
              icono: LucideIcons.search,
              titulo: 'Sin resultados',
              detalle: filtros.estaVacio
                  ? 'El catálogo está vacío.'
                  : 'Probá con otro término o quitá algún filtro.',
            ),
            AsyncData(:final value) => Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Text(
                    '${value.length} '
                    'libro${value.length == 1 ? '' : 's'}',
                    style: ShadTheme.of(context).textTheme.muted,
                  ),
                ),
                for (final item in value)
                  TarjetaLibro(
                    item: item,
                    onTap: () =>
                        context.push(Rutas.detalleLibro(item.libro.idLibro)),
                  ),
              ],
            ),
            AsyncError(:final error) => ShadAlert.destructive(
              icon: const Icon(LucideIcons.circleAlert),
              title: const Text('No pudimos cargar el catálogo'),
              description: Text('$error'),
            ),
            _ => const EsqueletoListaLibros(),
          },
        ],
      ),
    );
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
    final tema = ShadTheme.of(context);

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
                onChanged: (valor) => ref
                    .read(filtrosProvider.notifier)
                    .porDisciplina(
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
                onChanged: (valor) => ref
                    .read(filtrosProvider.notifier)
                    .porEditorial(
                      valor == null || valor.isEmpty ? null : valor,
                    ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            ShadSwitch(
              value: filtros.soloDisponibles,
              onChanged: (activo) =>
                  ref.read(filtrosProvider.notifier).soloDisponibles(activo),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'Sólo con ejemplares disponibles',
                style: tema.textTheme.small,
              ),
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

