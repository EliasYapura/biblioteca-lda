import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/tema/tema_app.dart';
import '../../../datos/modelos/libro.dart';

/// Fila del catálogo: título, autor y disponibilidad real del libro (RF-03, RF-05).
class TarjetaLibro extends StatelessWidget {
  const TarjetaLibro({required this.item, required this.onTap, super.key});

  final LibroConDisponibilidad item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final libro = item.libro;

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: ShadCard(
        padding: EdgeInsets.zero,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(8),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(libro.titulo, style: tema.textTheme.large),
                      const SizedBox(height: 2),
                      Text(libro.autor, style: tema.textTheme.muted),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          InsigniaDisponibilidad(item: item),
                          const SizedBox(width: 8),
                          Flexible(
                            child: Text(
                              libro.disciplina,
                              style: tema.textTheme.small.copyWith(
                                color: tema.colorScheme.mutedForeground,
                              ),
                              overflow: TextOverflow.ellipsis,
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

/// Insignia con el estado de disponibilidad del libro.
///
/// Cuando no quedan ejemplares libres informa la fecha del próximo que se devuelve, que
/// es el dato que el socio necesita para decidir si espera.
class InsigniaDisponibilidad extends StatelessWidget {
  const InsigniaDisponibilidad({required this.item, super.key});

  final LibroConDisponibilidad item;

  @override
  Widget build(BuildContext context) {
    final colores = ColoresEstado.de(context);

    if (item.hayDisponibles) {
      return _Insignia(
        color: colores.correcto,
        fondo: colores.fondoDe(colores.correcto),
        texto:
            '${item.ejemplaresDisponibles} de ${item.totalEjemplares} '
            'disponible${item.ejemplaresDisponibles == 1 ? '' : 's'}',
      );
    }

    final proxima = item.proximaDevolucion;

    return _Insignia(
      color: colores.atencion,
      fondo: colores.fondoDe(colores.atencion),
      texto: proxima == null
          ? 'Sin ejemplares disponibles'
          : 'Vuelve el ${Fechas.corta(proxima)}',
    );
  }
}

class _Insignia extends StatelessWidget {
  const _Insignia({
    required this.color,
    required this.fondo,
    required this.texto,
  });

  final Color color;
  final Color fondo;
  final String texto;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
    decoration: BoxDecoration(
      color: fondo,
      borderRadius: BorderRadius.circular(999),
    ),
    child: Text(
      texto,
      style: ShadTheme.of(
        context,
      ).textTheme.small.copyWith(color: color, fontWeight: FontWeight.w600),
    ),
  );
}
