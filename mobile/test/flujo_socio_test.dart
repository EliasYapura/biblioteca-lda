import 'package:biblioteca_movil/core/notificaciones/avisos_estado.dart';
import 'package:biblioteca_movil/core/notificaciones/servicio_avisos.dart';
import 'package:biblioteca_movil/datos/proveedores.dart';
import 'package:biblioteca_movil/main.dart';
import 'package:animations/animations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shadcn_ui/shadcn_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Recorrido completo del socio por la aplicación: registrarse, ingresar y pasar por
/// las cinco secciones.
///
/// Verifica que cada pantalla se arme con datos reales de la capa de datos, que es lo
/// que no alcanza a comprobar el analizador ni las pruebas de reglas.
void main() {
  /// Socio sembrado que no tiene cuenta, para poder registrarlo.
  const dni = '29888777';
  const correo = 'martin.quiroga@ejemplo.test';
  const usuario = 'mquiroga';
  const clave = 'claveDePrueba';

  setUp(() {
    SharedPreferences.setMockInitialValues({});
    initializeDateFormatting('es_AR');
  });

  Future<void> montar(WidgetTester tester) async {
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
        ],
        child: const AppBiblioteca(),
      ),
    );
    await tester.pumpAndSettle();
  }

  /// Deja que la capa de datos responda.
  ///
  /// `pumpAndSettle` sólo avanza el tiempo mientras haya cuadros programados, así que
  /// por sí solo no espera la demora simulada de los repositorios locales. Se avanza a
  /// mano y en varios pasos, porque una pantalla puede depender de varias consultas
  /// encadenadas y cada una necesita su propio cuadro para rearmarse.
  Future<void> asentar(WidgetTester tester) async {
    await tester.pump();
    for (var paso = 0; paso < 8; paso++) {
      await tester.pump(const Duration(milliseconds: 500));
    }
    await tester.pumpAndSettle();
  }

  Future<void> pulsar(WidgetTester tester, Finder finder) async {
    await tester.ensureVisible(finder);
    await tester.pumpAndSettle();
    await tester.tap(finder);
    await asentar(tester);
  }

  Future<void> escribir(WidgetTester tester, int campo, String texto) async {
    await tester.enterText(find.byType(EditableText).at(campo), texto);
    await tester.pumpAndSettle();
  }

  /// Crea la cuenta y abre la sesión pasando por las pantallas, como lo haría el socio.
  Future<void> registrarEIngresar(WidgetTester tester) async {
    // Sin sesión la aplicación abre en el catálogo público: se pasa al ingreso.
    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));
    await pulsar(tester, find.text('Regístrese'));

    await escribir(tester, 0, dni);
    await escribir(tester, 1, correo);
    await pulsar(tester, find.text('Continuar'));

    expect(find.textContaining('Paso 2 de 2'), findsOneWidget);

    await escribir(tester, 0, usuario);
    await escribir(tester, 1, clave);
    await escribir(tester, 2, clave);
    // "Crear cuenta" es también el título de la pantalla: hay que apuntar al botón.
    await pulsar(tester, find.widgetWithText(ShadButton, 'Crear cuenta'));

    // Vuelve al ingreso.
    expect(find.text('Ingresar'), findsOneWidget);

    await escribir(tester, 0, usuario);
    await escribir(tester, 1, clave);
    await pulsar(tester, find.text('Ingresar'));
  }

  Future<void> irA(WidgetTester tester, String seccion) async {
    await pulsar(
      tester,
      find.descendant(
        of: find.byType(NavigationBar),
        matching: find.text(seccion),
      ),
    );
  }

  testWidgets('el socio se registra, ingresa y ve su panel', (tester) async {
    await montar(tester);
    await registrarEIngresar(tester);

    // El panel saluda por el nombre y muestra el cupo de préstamos.
    expect(find.textContaining('Hola, Martín'), findsOneWidget);
    expect(find.text('Libros en su poder'), findsOneWidget);
    expect(find.text('0 de 3'), findsOneWidget);
    expect(find.text('Novedades del catálogo'), findsOneWidget);
  });

  testWidgets('el catálogo lista libros y permite buscar', (tester) async {
    await montar(tester);
    await registrarEIngresar(tester);
    await irA(tester, 'Catálogo');

    expect(find.text('Catálogo'), findsWidgets);
    expect(find.text('Fundamentos de Algoritmos'), findsOneWidget);

    // Al buscar, el resto del catálogo desaparece.
    await escribir(tester, 0, 'redes');
    await tester.pumpAndSettle(const Duration(seconds: 1));

    expect(find.text('Redes de Computadoras Aplicadas'), findsOneWidget);
    expect(find.text('Fundamentos de Algoritmos'), findsNothing);
  });

  testWidgets('el detalle del libro muestra su disponibilidad', (tester) async {
    await montar(tester);
    await registrarEIngresar(tester);
    await irA(tester, 'Catálogo');

    await pulsar(tester, find.text('Fundamentos de Algoritmos'));

    expect(find.text('Detalle del libro'), findsOneWidget);
    expect(find.text('Ficha'), findsOneWidget);
    // Tres ejemplares, uno prestado en los datos sembrados.
    expect(find.text('2 disponibles de 3'), findsOneWidget);
    expect(find.text('Reservar un ejemplar'), findsOneWidget);
  });

  testWidgets('el detalle del libro entra y sale con transición', (
    tester,
  ) async {
    await montar(tester);
    await registrarEIngresar(tester);
    await irA(tester, 'Catálogo');

    // El catálogo participa de la transición, no sólo el detalle: es lo que hace
    // que la vuelta se vea igual que la ida. Con el catálogo fuera de la
    // transición sólo se movía la capa de arriba y el regreso parecía un corte.
    expect(find.byType(SharedAxisTransition), findsWidgets);

    await pulsar(tester, find.text('Fundamentos de Algoritmos'));
    expect(find.text('Detalle del libro'), findsOneWidget);

    // Durante la transición de salida conviven las dos pantallas: el detalle
    // todavía está en el árbol y el catálogo ya se ve debajo.
    await tester.tap(find.byIcon(LucideIcons.arrowLeft));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.text('Detalle del libro'), findsOneWidget);
    expect(find.byType(SharedAxisTransition), findsWidgets);

    await tester.pumpAndSettle();
    expect(find.text('Detalle del libro'), findsNothing);
  });

  testWidgets('desde las novedades del inicio se abre el detalle y se vuelve', (
    tester,
  ) async {
    await montar(tester);
    await registrarEIngresar(tester);

    // Las novedades del panel llevan al mismo detalle que el catálogo.
    await pulsar(tester, find.text('Desarrollo de Aplicaciones Móviles'));
    expect(find.text('Detalle del libro'), findsOneWidget);

    await tester.tap(find.byIcon(LucideIcons.arrowLeft));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));
    expect(find.byType(SharedAxisTransition), findsWidgets);

    await tester.pumpAndSettle();

    // Y se vuelve al panel, que es desde donde se abrió.
    expect(find.text('Detalle del libro'), findsNothing);
    expect(find.text('Libros en su poder'), findsOneWidget);
  });

  testWidgets('préstamos y reservas arrancan vacíos para un socio nuevo', (
    tester,
  ) async {
    await montar(tester);
    await registrarEIngresar(tester);

    await irA(tester, 'Préstamos');
    expect(find.text('No tiene libros prestados'), findsOneWidget);

    await irA(tester, 'Reservas');
    expect(find.text('No tiene reservas pendientes'), findsOneWidget);
  });

  testWidgets('el perfil muestra los datos y el estado de sanción', (
    tester,
  ) async {
    await montar(tester);
    await registrarEIngresar(tester);
    await irA(tester, 'Perfil');

    expect(find.text('Mi perfil'), findsOneWidget);
    expect(find.text('Quiroga, Martín Ezequiel'), findsOneWidget);
    expect(find.text('Sin sanciones'), findsOneWidget);
    expect(find.text(dni), findsOneWidget);
    expect(find.text('Cerrar sesión'), findsOneWidget);
  });

  testWidgets('el carnet muestra el número de socio y un QR', (tester) async {
    await montar(tester);
    await registrarEIngresar(tester);

    await pulsar(tester, find.byIcon(LucideIcons.qrCode));

    expect(find.text('Mi carnet'), findsOneWidget);
    expect(find.text('Socio N.º 2'), findsOneWidget);
    expect(find.text('Quiroga, Martín Ezequiel'), findsOneWidget);
  });

  testWidgets('al cerrar sesión vuelve al ingreso', (tester) async {
    await montar(tester);
    await registrarEIngresar(tester);
    await irA(tester, 'Perfil');

    await pulsar(tester, find.text('Cerrar sesión'));

    expect(find.text('Ingresar'), findsOneWidget);
    expect(find.text('Mi perfil'), findsNothing);
  });

  testWidgets('el socio reserva un ejemplar y lo ve en sus reservas', (
    tester,
  ) async {
    await montar(tester);
    await registrarEIngresar(tester);
    await irA(tester, 'Catálogo');

    await pulsar(tester, find.text('Fundamentos de Algoritmos'));
    await pulsar(tester, find.text('Reservar un ejemplar'));

    expect(find.text('Reservar ejemplar'), findsOneWidget);

    await pulsar(tester, find.text('Confirmar reserva'));

    await irA(tester, 'Reservas');

    expect(find.text('No tiene reservas pendientes'), findsNothing);
    expect(find.text('Fundamentos de Algoritmos'), findsOneWidget);
    expect(find.textContaining('Fecha de retiro'), findsOneWidget);
  });
}
