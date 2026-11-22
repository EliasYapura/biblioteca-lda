import 'package:biblioteca_movil/core/notificaciones/avisos_estado.dart';
import 'package:biblioteca_movil/core/notificaciones/servicio_avisos.dart';
import 'package:biblioteca_movil/datos/proveedores.dart';
import 'package:biblioteca_movil/funcionalidades/acceso/estado/sesion_estado.dart';
import 'package:biblioteca_movil/main.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shadcn_ui/shadcn_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Verifica que la aplicación se arme de verdad: tema, navegación, guarda de sesión y
/// la primera pantalla. Es la prueba que detecta un error de composición que el
/// analizador no ve.
void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    initializeDateFormatting('es_AR');
  });

  /// Deja que la capa de datos responda: la demora simulada de los repositorios
  /// locales no avanza sola con `pumpAndSettle`.
  Future<void> asentar(WidgetTester tester) async {
    await tester.pump();
    for (var paso = 0; paso < 6; paso++) {
      await tester.pump(const Duration(milliseconds: 500));
    }
    await tester.pumpAndSettle();
  }

  /// Monta la aplicación en una superficie del tamaño de un teléfono, para que el
  /// layout se verifique al ancho real de uso y no al de escritorio.
  Future<void> montar(WidgetTester tester, {String? avisoDeSesion}) async {
    await tester.binding.setSurfaceSize(const Size(390, 844));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final preferencias = await SharedPreferences.getInstance();

    await tester.pumpWidget(
      ProviderScope(
        retry: sinReintentosAutomaticos,
        overrides: [
          preferenciasProvider.overrideWithValue(preferencias),
          // Sin servidor: el recorrido usa los datos ficticios.
          fuenteDatosProvider.overrideWithValue(FuenteDatos.local),
          // Las notificaciones del sistema no existen en el entorno de pruebas.
          servicioAvisosProvider.overrideWithValue(ServicioAvisosNulo()),
          if (avisoDeSesion != null)
            avisoSesionProvider.overrideWith(() => _AvisoFijo(avisoDeSesion)),
        ],
        child: const AppBiblioteca(),
      ),
    );
    await asentar(tester);
  }

  /// Desplaza hasta el control y lo pulsa.
  Future<void> pulsar(WidgetTester tester, Finder finder) async {
    await tester.ensureVisible(finder);
    await tester.pumpAndSettle();
    await tester.tap(finder);
    await asentar(tester);
  }

  Future<void> irAlIngreso(WidgetTester tester) =>
      pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));

  testWidgets('sin sesión, arranca en el catálogo público', (tester) async {
    await montar(tester);

    expect(find.text('Catálogo'), findsOneWidget);
    expect(find.widgetWithText(ShadButton, 'Ingresar'), findsOneWidget);
    // El visitante no ve la barra de secciones: sólo puede usar el catálogo.
    expect(find.byType(NavigationBar), findsNothing);
    expect(find.textContaining(' libros'), findsOneWidget);
  });

  testWidgets('el visitante ve el detalle de un libro y se le invita a ingresar', (
    tester,
  ) async {
    await montar(tester);

    await pulsar(tester, find.text('Fundamentos de Algoritmos'));

    expect(find.text('Detalle del libro'), findsOneWidget);
    expect(find.text('Ficha'), findsOneWidget);
    expect(find.text('Ingresar para reservar'), findsOneWidget);
    // La circulación es sólo para socios.
    expect(find.text('Reservar un ejemplar'), findsNothing);
    expect(find.textContaining('disponibles de'), findsNothing);
  });

  testWidgets('desde el ingreso se puede volver al catálogo sin ingresar', (
    tester,
  ) async {
    await montar(tester);
    await irAlIngreso(tester);

    expect(find.text('Registrarse'), findsOneWidget);

    await pulsar(tester, find.text('Ver el catálogo'));

    expect(find.text('Catálogo'), findsOneWidget);
  });

  testWidgets('si la sesión venció, el ingreso lo explica', (tester) async {
    await montar(tester, avisoDeSesion: 'La sesión venció. Es necesario ingresar nuevamente.');
    await irAlIngreso(tester);

    expect(find.text('Sesión cerrada'), findsOneWidget);
    expect(find.text('La sesión venció. Es necesario ingresar nuevamente.'), findsOneWidget);
  });

  testWidgets('el ingreso valida los campos vacíos', (tester) async {
    await montar(tester);
    await irAlIngreso(tester);

    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));

    expect(find.text('El usuario es obligatorio.'), findsOneWidget);
    expect(find.text('La contraseña es obligatoria.'), findsOneWidget);
  });

  testWidgets('se puede llegar al registro y volver', (tester) async {
    await montar(tester);
    await irAlIngreso(tester);

    await pulsar(tester, find.text('Registrarse'));

    expect(find.text('Crear cuenta'), findsOneWidget);
    expect(find.textContaining('Paso 1 de 2'), findsOneWidget);

    await pulsar(tester, find.text('Volver'));

    expect(find.text('Registrarse'), findsOneWidget);
  });

  testWidgets('el registro valida el formato del DNI', (tester) async {
    await montar(tester);
    await irAlIngreso(tester);

    await pulsar(tester, find.text('Registrarse'));

    // ShadInput no usa el TextField de Material: el campo editable es un
    // EditableText.
    await tester.enterText(find.byType(EditableText).first, '123');
    await pulsar(tester, find.text('Continuar'));

    expect(find.text('El DNI debe tener 8 dígitos, sin puntos.'), findsOneWidget);
  });
}

class _AvisoFijo extends AvisoSesionNotifier {
  _AvisoFijo(this._mensaje);

  final String _mensaje;

  @override
  String? build() => _mensaje;
}
