import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/router/rutas.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/excepciones.dart';

/// Registro de cuenta (RF-01, CU-01).
///
/// Dos pasos. Primero se verifica que el DNI corresponda a un socio activo sin cuenta;
/// recién después se piden usuario y contraseña. El alta de socio sigue siendo
/// presencial: acá sólo se crea el acceso de un socio que ya existe.
class PantallaRegistro extends ConsumerStatefulWidget {
  const PantallaRegistro({super.key});

  @override
  ConsumerState<PantallaRegistro> createState() => _PantallaRegistroState();
}

class _PantallaRegistroState extends ConsumerState<PantallaRegistro> {
  final _formularioDni = GlobalKey<ShadFormState>();
  final _formularioCuenta = GlobalKey<ShadFormState>();

  /// Longitud mínima de contraseña, igual que en el sistema web.
  static const int _minimoPassword = 6;

  bool _enviando = false;
  String? _error;
  String? _dniVerificado;

  Future<void> _verificarDni() async {
    if (!_formularioDni.currentState!.saveAndValidate()) return;

    final dni = (_formularioDni.currentState!.value['dni'] as String).trim();

    setState(() {
      _enviando = true;
      _error = null;
    });

    try {
      await ref.read(sesionRepositorioProvider).verificarDni(dni);
      if (mounted) setState(() => _dniVerificado = dni);
    } on ReglaNegocioExcepcion catch (e) {
      if (mounted) setState(() => _error = e.mensaje);
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  Future<void> _crearCuenta() async {
    if (!_formularioCuenta.currentState!.saveAndValidate()) return;

    final valores = _formularioCuenta.currentState!.value;
    final password = valores['password'] as String;

    if (password != valores['repetir']) {
      setState(() => _error = 'Las contraseñas no coinciden.');
      return;
    }

    setState(() {
      _enviando = true;
      _error = null;
    });

    try {
      await ref.read(sesionRepositorioProvider).registrar(
        dni: _dniVerificado!,
        nombreUsuario: valores['usuario'] as String,
        password: password,
      );

      if (!mounted) return;

      ShadToaster.of(context).show(
        const ShadToast(
          title: Text('Cuenta creada'),
          description: Text('Ya puede ingresar con su usuario y contraseña.'),
        ),
      );
      context.go(Rutas.ingreso);
    } on ReglaNegocioExcepcion catch (e) {
      if (mounted) setState(() => _error = e.mensaje);
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final enPasoCuenta = _dniVerificado != null;

    return Scaffold(
      backgroundColor: tema.colorScheme.background,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Align(
                    alignment: Alignment.centerLeft,
                    child: ShadButton.ghost(
                      onPressed: _enviando
                          ? null
                          : () => context.go(Rutas.ingreso),
                      leading: const Icon(LucideIcons.arrowLeft, size: 16),
                      child: const Text('Volver'),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text('Crear cuenta', style: tema.textTheme.h2),
                  const SizedBox(height: 4),
                  Text(
                    enPasoCuenta
                        ? 'Paso 2 de 2: elija su usuario y contraseña.'
                        : 'Paso 1 de 2: verifiquemos que ya seas socio.',
                    style: tema.textTheme.muted,
                  ),
                  const SizedBox(height: 24),
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 16),
                      child: ShadAlert.destructive(
                        icon: const Icon(LucideIcons.circleAlert),
                        description: Text(_error!),
                      ),
                    ),
                  if (enPasoCuenta)
                    _paso2(context)
                  else
                    _paso1(context),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _paso1(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      ShadForm(
        key: _formularioDni,
        child: ShadInputFormField(
          id: 'dni',
          label: const Text('DNI'),
          placeholder: const Text('Sin puntos ni espacios'),
          keyboardType: TextInputType.number,
          maxLength: 8,
          validator: (valor) {
            final dni = valor.trim();
            if (dni.isEmpty) return 'Ingrese su DNI.';
            if (!RegExp(r'^\d{7,8}$').hasMatch(dni)) {
              return 'El DNI debe tener 7 u 8 dígitos.';
            }

            return null;
          },
        ),
      ),
      const SizedBox(height: 8),
      Text(
        'Si todavía no sos socio de la biblioteca, acercate a darte de alta '
        'con tu DNI antes de usar la aplicación.',
        style: ShadTheme.of(context).textTheme.muted,
      ),
      const SizedBox(height: 20),
      ShadButton(
        onPressed: _enviando ? null : _verificarDni,
        child: _enviando ? const _Cargando() : const Text('Continuar'),
      ),
    ],
  );

  Widget _paso2(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      ShadAlert(
        icon: const Icon(LucideIcons.circleCheck),
        description: Text('DNI $_dniVerificado verificado.'),
      ),
      const SizedBox(height: 20),
      ShadForm(
        key: _formularioCuenta,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ShadInputFormField(
              id: 'usuario',
              label: const Text('Usuario'),
              placeholder: const Text('Con el que vas a ingresar'),
              textInputAction: TextInputAction.next,
              validator: (valor) {
                final usuario = valor.trim();
                if (usuario.isEmpty) return 'Elija un nombre de usuario.';
                if (usuario.length < 4) {
                  return 'Debe tener al menos 4 caracteres.';
                }
                if (!RegExp(r'^[a-zA-Z0-9._-]+$').hasMatch(usuario)) {
                  return 'Use sólo letras, números, punto, guion o guion bajo.';
                }

                return null;
              },
            ),
            const SizedBox(height: 16),
            ShadInputFormField(
              id: 'password',
              label: const Text('Contraseña'),
              obscureText: true,
              textInputAction: TextInputAction.next,
              validator: (valor) => valor.length < _minimoPassword
                  ? 'Debe tener al menos $_minimoPassword caracteres.'
                  : null,
            ),
            const SizedBox(height: 16),
            ShadInputFormField(
              id: 'repetir',
              label: const Text('Repetir contraseña'),
              obscureText: true,
              textInputAction: TextInputAction.done,
              validator: (valor) =>
                  valor.isEmpty ? 'Repita la contraseña.' : null,
            ),
          ],
        ),
      ),
      const SizedBox(height: 24),
      ShadButton(
        onPressed: _enviando ? null : _crearCuenta,
        child: _enviando ? const _Cargando() : const Text('Crear cuenta'),
      ),
    ],
  );
}

class _Cargando extends StatelessWidget {
  const _Cargando();

  @override
  Widget build(BuildContext context) => const SizedBox(
    height: 18,
    width: 18,
    child: CircularProgressIndicator(strokeWidth: 2),
  );
}
