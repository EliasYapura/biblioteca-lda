import 'package:biblioteca_movil/core/notificaciones/avisos_estado.dart';
import 'package:biblioteca_movil/core/notificaciones/servicio_avisos.dart';
import 'package:biblioteca_movil/datos/proveedores.dart';
import 'package:biblioteca_movil/main.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Verifica que la aplicación se arme de verdad: tema, navegación, guarda de sesión y
/// la primera pantalla. Es la prueba que detecta un error de composición que el
/// analizador no ve.
void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    initializeDateFormatting('es_AR');
  });

  /// Monta la aplicación en una superficie del tamaño de un teléfono, para que el
  /// layout se verifique al ancho real de uso y no al de escritorio.
  Future<void> montar(WidgetTester tester) async {
    await tester.binding.setSurfaceSize(const Size(390, 844));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final preferencias = await SharedPreferences.getInstance();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          preferenciasProvider.overrideWithValue(preferencias),
          // Las notificaciones del sistema no existen en el entorno de pruebas.
          servicioAvisosProvider.overrideWithValue(ServicioAvisosNulo()),
        ],
        child: const AppBiblioteca(),
      ),
    );
    await tester.pumpAndSettle();
  }

  /// Desplaza hasta el control y lo pulsa.
  Future<void> pulsar(WidgetTester tester, Finder finder) async {
    await tester.ensureVisible(finder);
    await tester.pumpAndSettle();
    await tester.tap(finder);
    await tester.pumpAndSettle();
  }

  testWidgets('sin sesión, arranca en la pantalla de ingreso', (tester) async {
    await montar(tester);

    expect(find.text('Biblioteca'), findsOneWidget);
    expect(find.text('Ingresar'), findsOneWidget);
    expect(find.text('Registrate'), findsOneWidget);
  });

  testWidgets('el ingreso valida los campos vacíos', (tester) async {
    await montar(tester);

    await pulsar(tester, find.text('Ingresar'));

    expect(find.text('Ingrese su usuario.'), findsOneWidget);
    expect(find.text('Ingrese su contraseña.'), findsOneWidget);
  });

  testWidgets('se puede llegar al registro y volver', (tester) async {
    await montar(tester);

    await pulsar(tester, find.text('Registrate'));

    expect(find.text('Crear cuenta'), findsOneWidget);
    expect(find.textContaining('Paso 1 de 2'), findsOneWidget);

    await pulsar(tester, find.text('Volver'));

    expect(find.text('Ingresar'), findsOneWidget);
  });

  testWidgets('el registro valida el formato del DNI', (tester) async {
    await montar(tester);

    await pulsar(tester, find.text('Registrate'));

    // ShadInput no usa el TextField de Material: el campo editable es un
    // EditableText.
    await tester.enterText(find.byType(EditableText).first, '123');
    await pulsar(tester, find.text('Continuar'));

    expect(find.text('El DNI debe tener 7 u 8 dígitos.'), findsOneWidget);
  });
}
