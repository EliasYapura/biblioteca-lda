import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

/// Tema de la aplicación, claro y oscuro (RF-16).
///
/// Se usa la paleta `slate` de shadcn como base. La tipografía es la que trae
/// shadcn_ui por defecto: no se sobreescribe con una fuente que haya que descargar,
/// para que la aplicación se vea igual sin conexión (RNF-03).
class TemaApp {
  const TemaApp._();

  static ShadThemeData get claro => ShadThemeData(
    colorScheme: const ShadSlateColorScheme.light(),
    brightness: Brightness.light,
  );

  static ShadThemeData get oscuro => ShadThemeData(
    colorScheme: const ShadSlateColorScheme.dark(),
    brightness: Brightness.dark,
  );
}

/// Colores con significado propio, para los estados que la paleta base no cubre.
///
/// Se resuelven según el brillo del tema activo, de manera que el contraste se mantenga
/// en claro y en oscuro (RNF-08).
class ColoresEstado {
  const ColoresEstado._(this._oscuro);

  factory ColoresEstado.de(BuildContext context) =>
      ColoresEstado._(ShadTheme.of(context).brightness == Brightness.dark);

  final bool _oscuro;

  /// Todo en orden: ejemplar disponible, préstamo en término.
  Color get correcto =>
      _oscuro ? const Color(0xFF4ADE80) : const Color(0xFF15803D);

  /// Atención: vence pronto, plazo de retiro por terminar.
  Color get atencion =>
      _oscuro ? const Color(0xFFFBBF24) : const Color(0xFFB45309);

  /// Problema: préstamo vencido, socio sancionado.
  Color get problema =>
      _oscuro ? const Color(0xFFF87171) : const Color(0xFFB91C1C);

  /// Fondo tenue del mismo color, para insignias y tarjetas de estado.
  Color fondoDe(Color color) => color.withValues(alpha: _oscuro ? 0.18 : 0.10);
}
