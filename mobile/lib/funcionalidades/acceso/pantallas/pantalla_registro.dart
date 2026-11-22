import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/router/rutas.dart';
import '../../../core/tema/boton_tema.dart';
import '../../../core/widgets/campo_contrasena.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/excepciones.dart';

/// Registro de cuenta (RF-01, CU-01).
///
/// Dos pasos. Primero el socio prueba que es él con dos datos de su ficha, el DNI y el
/// correo que dejó en la biblioteca; recién después se piden usuario y contraseña. El
/// alta de socio sigue siendo presencial: acá sólo se crea el acceso de un socio que ya
/// existe.
class PantallaRegistro extends ConsumerStatefulWidget {
  const PantallaRegistro({super.key});

  @override
  ConsumerState<PantallaRegistro> createState() => _PantallaRegistroState();
}

class _PantallaRegistroState extends ConsumerState<PantallaRegistro> {
  final _formularioIdentidad = GlobalKey<ShadFormState>();
  final _formularioCuenta = GlobalKey<ShadFormState>();

  /// Longitud mínima de contraseña, igual que en el sistema web.
  static const int _minimoPassword = 6;

  bool _enviando = false;
  String? _error;
  /// DNI y correo ya verificados. El registro los vuelve a enviar: el servidor repite
  /// la verificación porque el primer paso no deja nada guardado.
  String? _dniVerificado;
  String? _correoVerificado;

  Future<void> _verificarIdentidad() async {
    if (!_formularioIdentidad.currentState!.saveAndValidate()) return;

    final valores = _formularioIdentidad.currentState!.value;
    final dni = (valores['dni'] as String).trim();
    final correo = (valores['correo'] as String).trim();

    setState(() {
      _enviando = true;
      _error = null;
    });

    try {
      await ref
          .read(sesionRepositorioProvider)
          .verificarIdentidad(dni: dni, correo: correo);
      if (mounted) {
        setState(() {
          _dniVerificado = dni;
          _correoVerificado = correo;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = _mensaje(e));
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
        correo: _correoVerificado!,
        nombreUsuario: valores['usuario'] as String,
        password: password,
      );

      if (!mounted) return;

      ShadToaster.of(context).show(
        const ShadToast(
          title: Text('Cuenta creada'),
          description: Text('Ya es posible ingresar con el usuario y la contraseña elegidos.'),
        ),
      );
      context.go(Rutas.ingreso);
    } catch (e) {
      if (mounted) setState(() => _error = _mensaje(e));
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  /// Un error de validación del servidor trae el mensaje de cada campo: se muestra el
  /// del campo, que es más útil que el genérico.
  static String _mensaje(Object error) => switch (error) {
    ValidacionExcepcion(:final errores) when errores.isNotEmpty =>
      errores.values.expand((mensajes) => mensajes).first,
    _ => mensajeDeError(error),
  };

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
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      ShadButton.ghost(
                        onPressed: _enviando
                            ? null
                            : () => context.go(Rutas.ingreso),
                        leading: const Icon(LucideIcons.arrowLeft, size: 16),
                        child: const Text('Volver'),
                      ),
                      const BotonTema(),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text('Crear cuenta', style: tema.textTheme.h2),
                  const SizedBox(height: 4),
                  Text(
                    enPasoCuenta
                        ? 'Paso 2 de 2: elegir usuario y contraseña.'
                        : 'Paso 1 de 2: verificar los datos de socio.',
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
        key: _formularioIdentidad,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ShadInputFormField(
              id: 'dni',
              label: const Text('DNI'),
              placeholder: const Text('Sin puntos ni espacios'),
              keyboardType: TextInputType.number,
              textInputAction: TextInputAction.next,
              maxLength: 8,
              validator: (valor) {
                final dni = valor.trim();
                if (dni.isEmpty) return 'El DNI es obligatorio.';
                // Igual que el alta de socios del sistema web.
                if (!RegExp(r'^\d{8}$').hasMatch(dni)) {
                  return 'El DNI debe tener 8 dígitos, sin puntos.';
                }

                return null;
              },
            ),
            const SizedBox(height: 8),
            ShadInputFormField(
              id: 'correo',
              label: const Text('Correo electrónico'),
              placeholder: const Text('El registrado en la biblioteca'),
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.done,
              autofillHints: const [AutofillHints.email],
              validator: (valor) {
                final correo = valor.trim();
                if (correo.isEmpty) {
                  return 'El correo electrónico es obligatorio.';
                }
                if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(correo)) {
                  return 'El correo electrónico no es válido.';
                }

                return null;
              },
            ),
          ],
        ),
      ),
      const SizedBox(height: 8),
      Text(
        'Se piden los dos datos para confirmar que la cuenta es del socio. Para '
        'hacerse socio, o si no se recuerda el correo registrado, hay que '
        'acercarse a la biblioteca con el DNI.',
        style: ShadTheme.of(context).textTheme.muted,
      ),
      const SizedBox(height: 20),
      ShadButton(
        onPressed: _enviando ? null : _verificarIdentidad,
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
              placeholder: const Text('Con el que se va a ingresar'),
              textInputAction: TextInputAction.next,
              validator: (valor) {
                final usuario = valor.trim();
                if (usuario.isEmpty) return 'El nombre de usuario es obligatorio.';
                if (usuario.length < 4) {
                  return 'Debe tener al menos 4 caracteres.';
                }
                if (usuario.length > 50) {
                  return 'No puede superar los 50 caracteres.';
                }
                // Mismas reglas que el servidor.
                if (!RegExp(r'^[a-z0-9._-]+$').hasMatch(usuario)) {
                  return 'Sólo se admiten minúsculas, números, punto, guion o guion bajo.';
                }

                return null;
              },
            ),
            const SizedBox(height: 16),
            CampoContrasena(
              id: 'password',
              label: 'Contraseña',
              textInputAction: TextInputAction.next,
              validator: (valor) => valor.length < _minimoPassword
                  ? 'Debe tener al menos $_minimoPassword caracteres.'
                  : null,
            ),
            const SizedBox(height: 16),
            CampoContrasena(
              id: 'repetir',
              label: 'Repetir contraseña',
              textInputAction: TextInputAction.done,
              validator: (valor) =>
                  valor.isEmpty ? 'Falta repetir la contraseña.' : null,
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
