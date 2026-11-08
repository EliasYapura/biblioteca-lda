import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/tema/tema_app.dart';
import '../../../datos/modelos/libro.dart';

/// Fila del catálogo: portada, título, autor y disponibilidad (RF-03, RF-05).
///
/// Con [circulacion] muestra cuántos ejemplares hay libres y cuándo vuelve el próximo;
/// sin ella, que es el caso del visitante, sólo si hay alguno disponible.
class TarjetaLibro extends StatelessWidget {
  const TarjetaLibro({
    required this.libro,
    required this.onTap,
    this.circulacion,
    super.key,
  });

  final Libro libro;
  final Circulacion? circulacion;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: ShadCard(
        padding: EdgeInsets.zero,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(8),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                PortadaLibro(url: libro.portadaUrl, ancho: 56),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (libro.esNovedad || libro.destacado)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 6),
                          child: InsigniasCatalogo(libro: libro),
                        ),
                      Text(libro.titulo, style: tema.textTheme.large),
                      const SizedBox(height: 2),
                      Text(libro.autor, style: tema.textTheme.muted),
                      if (libro.descripcionBreve case final breve?)
                        Padding(
                          padding: const EdgeInsets.only(top: 6),
                          child: Text(
                            breve,
                            style: tema.textTheme.small.copyWith(
                              color: tema.colorScheme.mutedForeground,
                            ),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      const SizedBox(height: 10),
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          InsigniaDisponibilidad(
                            libro: libro,
                            circulacion: circulacion,
                          ),
                          Text(
                            libro.disciplina,
                            style: tema.textTheme.small.copyWith(
                              color: tema.colorScheme.mutedForeground,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                Icon(
                  LucideIcons.chevronRight,
                  size: 18,
                  color: tema.colorScheme.mutedForeground,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Portada del libro, o un ícono en su lugar si no tiene o no se pudo descargar.
class PortadaLibro extends StatelessWidget {
  const PortadaLibro({required this.url, required this.ancho, super.key});

  final String? url;
  final double ancho;

  @override
  Widget build(BuildContext context) {
    final colores = ShadTheme.of(context).colorScheme;
    // Proporción habitual de una tapa: 2 de ancho por 3 de alto.
    final alto = ancho * 1.5;

    final sustituto = Container(
      width: ancho,
      height: alto,
      decoration: BoxDecoration(
        color: colores.muted,
        borderRadius: BorderRadius.circular(6),
      ),
      child: Icon(
        LucideIcons.bookOpen,
        size: ancho * 0.4,
        color: colores.mutedForeground,
      ),
    );

    final direccion = url;
    if (direccion == null) return sustituto;

    return ClipRRect(
      borderRadius: BorderRadius.circular(6),
      child: Image.network(
        direccion,
        width: ancho,
        height: alto,
        fit: BoxFit.cover,
        semanticLabel: 'Portada',
        // Sin conexión o sin imagen, la tarjeta no pierde su forma.
        errorBuilder: (context, error, stack) => sustituto,
        loadingBuilder: (context, child, progreso) =>
            progreso == null ? child : sustituto,
      ),
    );
  }
}

/// Insignias de novedad y destacado.
class InsigniasCatalogo extends StatelessWidget {
  const InsigniasCatalogo({required this.libro, super.key});

  final Libro libro;

  @override
  Widget build(BuildContext context) {
    final colores = ColoresEstado.de(context);
    final primario = ShadTheme.of(context).colorScheme.primary;

    return Wrap(
      spacing: 6,
      runSpacing: 4,
      children: [
        if (libro.destacado)
          _Insignia(
            color: colores.atencion,
            fondo: colores.fondoDe(colores.atencion),
            texto: 'Destacado',
            icono: LucideIcons.star,
          ),
        if (libro.esNovedad)
          _Insignia(
            color: primario,
            fondo: primario.withValues(alpha: 0.10),
            texto: 'Novedad',
            icono: LucideIcons.sparkles,
          ),
      ],
    );
  }
}

/// Insignia con el estado de disponibilidad del libro.
///
/// Con la circulación, cuando no quedan ejemplares libres informa la fecha del próximo
/// que se devuelve, que es el dato que el socio necesita para decidir si espera.
class InsigniaDisponibilidad extends StatelessWidget {
  const InsigniaDisponibilidad({
    required this.libro,
    this.circulacion,
    super.key,
  });

  final Libro libro;
  final Circulacion? circulacion;

  @override
  Widget build(BuildContext context) {
    final colores = ColoresEstado.de(context);
    final libres = _Insignia(
      color: colores.correcto,
      fondo: colores.fondoDe(colores.correcto),
      texto: 'Disponible',
    );
    final ocupados = _Insignia(
      color: colores.atencion,
      fondo: colores.fondoDe(colores.atencion),
      texto: 'Sin ejemplares disponibles',
    );

    final datos = circulacion;
    if (datos == null) return libro.disponible ? libres : ocupados;

    if (datos.hayDisponibles) {
      return _Insignia(
        color: colores.correcto,
        fondo: colores.fondoDe(colores.correcto),
        texto:
            '${datos.ejemplaresDisponibles} de ${datos.totalEjemplares} '
            'disponible${datos.ejemplaresDisponibles == 1 ? '' : 's'}',
      );
    }

    return switch (datos.proximaDevolucion) {
      final proxima? => _Insignia(
        color: colores.atencion,
        fondo: colores.fondoDe(colores.atencion),
        texto: 'Vuelve el ${Fechas.corta(proxima)}',
      ),
      null => ocupados,
    };
  }
}

class _Insignia extends StatelessWidget {
  const _Insignia({
    required this.color,
    required this.fondo,
    required this.texto,
    this.icono,
  });

  final Color color;
  final Color fondo;
  final String texto;
  final IconData? icono;

  @override
  Widget build(BuildContext context) {
    final estilo = ShadTheme.of(
      context,
    ).textTheme.small.copyWith(color: color, fontWeight: FontWeight.w600);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: fondo,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icono case final icono?) ...[
            Icon(icono, size: 12, color: color),
            const SizedBox(width: 4),
          ],
          // Con la portada al costado queda poco ancho: el texto se parte en dos
          // líneas antes que desbordar la tarjeta.
          Flexible(child: Text(texto, style: estilo)),
        ],
      ),
    );
  }
}
