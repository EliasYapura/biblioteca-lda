import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

/// Encabezado y cuerpo comunes a las pantallas de la aplicación.
///
/// Centraliza el margen lateral, el área segura y el estilo del título, para que todas
/// las secciones se vean iguales sin repetir el armado en cada pantalla.
class Pagina extends StatelessWidget {
  const Pagina({
    required this.titulo,
    required this.child,
    this.subtitulo,
    this.acciones = const [],
    this.desplazable = true,
    super.key,
  });

  final String titulo;
  final String? subtitulo;
  final List<Widget> acciones;
  final Widget child;

  /// Si el cuerpo se envuelve en un desplazador. Las pantallas que ya traen su propia
  /// lista desplazable pasan `false`.
  final bool desplazable;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);

    final encabezado = Padding(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(titulo, style: tema.textTheme.h3),
                if (subtitulo != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(
                      subtitulo!,
                      style: tema.textTheme.muted,
                    ),
                  ),
              ],
            ),
          ),
          ...acciones,
        ],
      ),
    );

    return SafeArea(
      bottom: false,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          encabezado,
          Expanded(
            child: desplazable
                ? SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
                    child: child,
                  )
                : child,
          ),
        ],
      ),
    );
  }
}

/// Mensaje para cuando una lista no tiene elementos.
class EstadoVacio extends StatelessWidget {
  const EstadoVacio({
    required this.icono,
    required this.titulo,
    this.detalle,
    super.key,
  });

  final IconData icono;
  final String titulo;
  final String? detalle;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 48, horizontal: 24),
      child: Column(
        children: [
          Icon(icono, size: 40, color: tema.colorScheme.mutedForeground),
          const SizedBox(height: 12),
          Text(
            titulo,
            style: tema.textTheme.large,
            textAlign: TextAlign.center,
          ),
          if (detalle != null) ...[
            const SizedBox(height: 4),
            Text(
              detalle!,
              style: tema.textTheme.muted,
              textAlign: TextAlign.center,
            ),
          ],
        ],
      ),
    );
  }
}
