import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:pretty_qr_code/pretty_qr_code.dart';
import 'package:shadcn_ui/shadcn_ui.dart';

import '../../../core/formato/fechas.dart';
import '../../../core/tema/boton_tema.dart';
import '../../acceso/estado/sesion_estado.dart';

/// Carnet digital del socio (RF-15, CU-08).
///
/// Muestra un QR con el número de socio para que lo lean en el mostrador. No usa la
/// cámara ni pide permisos, y funciona sin conexión: el código se genera en el
/// dispositivo a partir de datos que la aplicación ya tiene.
class PantallaCarnet extends ConsumerWidget {
  const PantallaCarnet({super.key});

  /// Contenido del código. Lleva un prefijo para que un lector del mostrador pueda
  /// distinguir un carnet de la biblioteca de cualquier otro QR.
  static String contenidoQr(int idSocio) => 'BIBLIO:SOCIO:$idSocio';

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tema = ShadTheme.of(context);
    final socio = ref.watch(sesionProvider)?.socio;

    if (socio == null) return const SizedBox.shrink();

    return Scaffold(
      backgroundColor: tema.colorScheme.background,
      body: SafeArea(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 12, 12, 0),
              child: Row(
                children: [
                  ShadIconButton.ghost(
                    icon: const Icon(LucideIcons.arrowLeft),
                    onPressed: () => context.pop(),
                  ),
                  Expanded(
                    child: Text(
                      'Mi carnet',
                      style: tema.textTheme.h4,
                      textAlign: TextAlign.center,
                    ),
                  ),
                  const BotonTema(),
                ],
              ),
            ),
            Expanded(
              child: Center(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(24),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 360),
                    child: ShadCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(
                            'Biblioteca',
                            style: tema.textTheme.muted,
                            textAlign: TextAlign.center,
                          ),
                          const SizedBox(height: 16),
                          // Fondo claro fijo: el QR tiene que leerse igual con el
                          // tema oscuro activo.
                          Container(
                            padding: const EdgeInsets.all(16),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: AspectRatio(
                              aspectRatio: 1,
                              child: PrettyQrView.data(
                                data: contenidoQr(socio.idSocio),
                                errorCorrectLevel: QrErrorCorrectLevel.M,
                                decoration: const PrettyQrDecoration(
                                  shape: PrettyQrSmoothSymbol(
                                    color: Color(0xFF0F172A),
                                  ),
                                  quietZone: PrettyQrQuietZone.modules(2),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 20),
                          Text(
                            'Socio N.º ${socio.idSocio}',
                            style: tema.textTheme.h3,
                            textAlign: TextAlign.center,
                          ),
                          const SizedBox(height: 4),
                          Text(
                            socio.nombreCompleto,
                            style: tema.textTheme.large,
                            textAlign: TextAlign.center,
                          ),
                          const SizedBox(height: 16),
                          const ShadSeparator.horizontal(),
                          const SizedBox(height: 12),
                          _Dato(etiqueta: 'DNI', valor: socio.dni),
                          _Dato(
                            etiqueta: 'Condición',
                            valor: socio.tipo.etiqueta,
                          ),
                          _Dato(
                            etiqueta: 'Socio desde',
                            valor: Fechas.corta(socio.fechaAlta),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _Dato extends StatelessWidget {
  const _Dato({required this.etiqueta, required this.valor});

  final String etiqueta;
  final String valor;

  @override
  Widget build(BuildContext context) {
    final tema = ShadTheme.of(context);

    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(etiqueta, style: tema.textTheme.muted),
          const SizedBox(width: 12),
          // Flexible para que un valor largo se ajuste en lugar de desbordar.
          Flexible(
            child: Text(
              valor,
              style: tema.textTheme.small,
              textAlign: TextAlign.end,
            ),
          ),
        ],
      ),
    );
  }
}
