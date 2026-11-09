import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../datos/repositorios/excepciones.dart';

/// Error al cargar datos, con un botón para volver a intentarlo.
///
/// Es el mismo para todas las pantallas: la falta de conexión se distingue del resto
/// —otro ícono y el título "Sin conexión"— porque es lo único que el socio puede
/// resolver por su cuenta. El texto sale siempre de [mensajeDeError], así que nunca se
/// muestra el detalle técnico de una excepción.
class ErrorConReintento extends StatelessWidget {
  const ErrorConReintento({
    required this.titulo,
    required this.error,
    required this.onReintentar,
    super.key,
  });

  /// Qué no se pudo cargar, para los errores que no son de conexión.
  final String titulo;
  final Object error;
  final VoidCallback onReintentar;

  @override
  Widget build(BuildContext context) {
    final sinConexion = error is SinConexionExcepcion;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ShadAlert.destructive(
          icon: Icon(sinConexion ? LucideIcons.wifiOff : LucideIcons.circleAlert),
          title: Text(sinConexion ? 'Sin conexión' : titulo),
          description: Text(mensajeDeError(error)),
        ),
        const SizedBox(height: 10),
        ShadButton.outline(
          leading: const Icon(LucideIcons.refreshCw, size: 15),
          onPressed: onReintentar,
          child: const Text('Reintentar'),
        ),
      ],
    );
  }
}

/// Título para el aviso de una operación que no se pudo completar: "Sin conexión" si
/// faltó la red, o [titulo] para cualquier otro rechazo.
String tituloDeError(Object error, String titulo) =>
    error is SinConexionExcepcion ? 'Sin conexión' : titulo;
