import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../datos/repositorios/excepciones.dart';
import '../tema/boton_tema.dart';
import 'error_con_reintento.dart';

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
    this.alRefrescar,
    super.key,
  });

  final String titulo;
  final String? subtitulo;
  final List<Widget> acciones;
  final Widget child;

  /// Si el cuerpo se envuelve en un desplazador. Las pantallas que ya traen su propia
  /// lista desplazable pasan `false`.
  final bool desplazable;

  /// Qué hacer al deslizar hacia abajo desde el principio de la página, o `null` si la
  /// página no se actualiza así. Sólo se usa con [desplazable].
  ///
  /// Los datos del socio cambian también desde el sistema web —una renovación aprobada,
  /// un préstamo registrado en el mostrador—, y es la forma de traerlos sin salir de la
  /// pantalla. También sirve para reintentar después de un error de conexión.
  final Future<void> Function()? alRefrescar;

  /// Actualiza y, si no se pudo, lo avisa sin quitar lo que ya estaba en pantalla.
  Future<void> _refrescar(BuildContext context) async {
    try {
      await alRefrescar!();
    } catch (e) {
      if (!context.mounted) return;
      ShadToaster.of(context).show(
        ShadToast.destructive(
          title: Text(tituloDeError(e, 'No pudimos actualizar')),
          description: Text(mensajeDeError(e)),
        ),
      );
    }
  }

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
          // El cambio de modo claro u oscuro está en todas las pantallas.
          const BotonTema(),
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
            child: !desplazable
                ? child
                : alRefrescar == null
                ? SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
                    child: child,
                  )
                : RefreshIndicator(
                    onRefresh: () => _refrescar(context),
                    color: tema.colorScheme.primary,
                    backgroundColor: tema.colorScheme.card,
                    child: SingleChildScrollView(
                      // Para poder deslizar aunque el contenido entre en la pantalla,
                      // como un error o una lista vacía.
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
                      child: child,
                    ),
                  ),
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
