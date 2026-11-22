import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/router/rutas.dart';
import '../../../core/tema/boton_tema.dart';
import '../../../core/widgets/campo_contrasena.dart';
import '../../../datos/local/sesion_repositorio_local.dart';
import '../../../datos/proveedores.dart';
import '../../../datos/repositorios/excepciones.dart';
import '../estado/sesion_estado.dart';

/// Ingreso a la aplicación (RF-02, CU-02).
///
/// El mensaje de error es siempre el mismo para usuario inexistente y contraseña
/// incorrecta: no se puede averiguar qué cuentas existen.
class PantallaIngreso extends ConsumerStatefulWidget {
  const PantallaIngreso({super.key});

  @override
  ConsumerState<PantallaIngreso> createState() => _PantallaIngresoState();
}

class _PantallaIngresoState extends ConsumerState<PantallaIngreso> {
  final _formulario = GlobalKey<ShadFormState>();

  bool _enviando = false;
  String? _error;

  Future<void> _ingresar() async {
    if (!_formulario.currentState!.saveAndValidate()) return;

    final valores = _formulario.currentState!.value;

    setState(() {
      _enviando = true;
      _error = null;
    });

    try {
      await ref.read(sesionProvider.notifier).ingresar(
        nombreUsuario: valores['usuario'] as String,
        password: valores['password'] as String,
      );
      // La guarda de rutas lleva al panel de inicio en cuanto hay sesión.
    } catch (e) {
      // Credenciales inválidas, cuenta del personal, demasiados intentos, sin
      // conexión: cada excepción trae su mensaje para el usuario.
      if (mounted) setState(() => _error = mensajeDeError(e));
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);
    final aviso = ref.watch(avisoSesionProvider);
    // El aviso de la clave de demostración sólo tiene sentido con los datos locales.
    final faltaClaveDemo =
        ref.watch(sesionRepositorioProvider) is SesionRepositorioLocal &&
        !SesionRepositorioLocal.hayClaveConfigurada;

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
                  const Align(
                    alignment: Alignment.centerRight,
                    child: BotonTema(),
                  ),
                  Icon(
                    LucideIcons.library,
                    size: 44,
                    color: tema.colorScheme.primary,
                  ),
                  const SizedBox(height: 16),
                  Text(
                    'Biblioteca',
                    style: tema.textTheme.h2,
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 28),
                  if (aviso != null && _error == null)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 16),
                      child: ShadAlert(
                        icon: const Icon(LucideIcons.clock),
                        title: const Text('Sesión cerrada'),
                        description: Text(aviso),
                      ),
                    ),
                  if (faltaClaveDemo)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 16),
                      child: ShadAlert(
                        icon: const Icon(LucideIcons.info),
                        title: const Text('Modo demostración sin clave'),
                        description: const Text(
                          'Ejecutar la aplicación con '
                          '--dart-define=CLAVE_DEMO=suClave para poder ingresar '
                          'con las cuentas de prueba.',
                        ),
                      ),
                    ),
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 16),
                      child: ShadAlert.destructive(
                        icon: const Icon(LucideIcons.circleAlert),
                        description: Text(_error!),
                      ),
                    ),
                  ShadForm(
                    key: _formulario,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        ShadInputFormField(
                          id: 'usuario',
                          label: const Text('Usuario'),
                          placeholder: const Text('Nombre de usuario'),
                          keyboardType: TextInputType.text,
                          textInputAction: TextInputAction.next,
                          autofillHints: const [AutofillHints.username],
                          validator: (valor) => valor.trim().isEmpty
                              ? 'El usuario es obligatorio.'
                              : null,
                        ),
                        const SizedBox(height: 16),
                        CampoContrasena(
                          id: 'password',
                          label: 'Contraseña',
                          placeholder: 'Contraseña de la cuenta',
                          textInputAction: TextInputAction.done,
                          autofillHints: const [AutofillHints.password],
                          validator: (valor) => valor.isEmpty
                              ? 'La contraseña es obligatoria.'
                              : null,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                  ShadButton(
                    onPressed: _enviando ? null : _ingresar,
                    child: _enviando
                        ? const SizedBox(
                            height: 18,
                            width: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Text('Ingresar'),
                  ),
                  const SizedBox(height: 16),
                  // La explicación va fuera del botón: el contenido de un
                  // ShadButton no se ajusta al ancho disponible, así que una
                  // etiqueta larga desborda en pantallas angostas.
                  Text(
                    '¿Todavía sin cuenta?',
                    style: tema.textTheme.muted,
                    textAlign: TextAlign.center,
                  ),
                  ShadButton.link(
                    onPressed: _enviando
                        ? null
                        : () => context.go(Rutas.registro),
                    child: const Text('Registrarse'),
                  ),
                  const SizedBox(height: 8),
                  // El catálogo es público (enunciado de la Etapa 2, punto 1).
                  Text(
                    'El catálogo también se puede consultar sin cuenta.',
                    style: tema.textTheme.muted,
                    textAlign: TextAlign.center,
                  ),
                  ShadButton.link(
                    onPressed: _enviando
                        ? null
                        : () => context.go(Rutas.catalogo),
                    child: const Text('Ver el catálogo'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
