import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

/// Campo de formulario para una contraseña, con el botón del ojo para mostrarla u
/// ocultarla mientras se escribe.
///
/// Arranca oculta. Verla sirve para comprobar que se escribió bien antes de enviar,
/// sobre todo en el teclado del teléfono.
class CampoContrasena extends StatefulWidget {
  const CampoContrasena({
    required this.id,
    required this.label,
    this.placeholder,
    this.textInputAction,
    this.autofillHints,
    this.validator,
    super.key,
  });

  final String id;
  final String label;
  final String? placeholder;
  final TextInputAction? textInputAction;
  final Iterable<String>? autofillHints;
  final String? Function(String valor)? validator;

  @override
  State<CampoContrasena> createState() => _CampoContrasenaState();
}

class _CampoContrasenaState extends State<CampoContrasena> {
  bool _oculta = true;

  @override
  Widget build(BuildContext context) {
    return ShadInputFormField(
      id: widget.id,
      label: Text(widget.label),
      placeholder: widget.placeholder == null
          ? null
          : Text(widget.placeholder!),
      obscureText: _oculta,
      textInputAction: widget.textInputAction,
      autofillHints: widget.autofillHints,
      validator: widget.validator,
      trailing: SizedBox.square(
        dimension: 24,
        child: OverflowBox(
          maxWidth: 32,
          maxHeight: 32,
          child: Semantics(
            button: true,
            label: _oculta ? 'Mostrar contraseña' : 'Ocultar contraseña',
            child: ShadIconButton.ghost(
              iconSize: 20,
              padding: const EdgeInsets.all(4),
              icon: Icon(_oculta ? LucideIcons.eye : LucideIcons.eyeOff),
              onPressed: () => setState(() => _oculta = !_oculta),
            ),
          ),
        ),
      ),
    );
  }
}
