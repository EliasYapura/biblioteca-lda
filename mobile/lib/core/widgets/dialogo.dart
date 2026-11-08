import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

/// Diálogo de confirmación de la aplicación.
///
/// Envuelve [ShadDialog] para resolver un detalle de layout: en pantallas angostas
/// shadcn_ui estira los botones de acción a todo el ancho, pero los sigue ubicando en
/// una fila horizontal, con lo cual dos botones desbordan. Acá se elige el eje según el
/// ancho disponible y, cuando se apilan, la acción principal queda arriba.
class DialogoBiblioteca extends StatelessWidget {
  const DialogoBiblioteca({
    required this.titulo,
    required this.acciones,
    this.descripcion,
    this.child,
    super.key,
  });

  final Widget titulo;
  final Widget? descripcion;

  /// Acciones de menor a mayor importancia: la última es la principal.
  final List<Widget> acciones;

  final Widget? child;

  @override
  Widget build(BuildContext context) => ShadDialog(
    title: titulo,
    description: descripcion,
    // Las acciones van siempre apiladas: es una aplicación de teléfono, y dos
    // botones en una fila no entran a lo ancho de la pantalla.
    actionsAxis: Axis.vertical,
    actionsMainAxisSize: MainAxisSize.max,
    // Al apilarse se invierte el orden, para que la acción principal quede arriba.
    actionsVerticalDirection: VerticalDirection.up,
    actions: acciones,
    child: child,
  );
}
