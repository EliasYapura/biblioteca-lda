import 'dart:convert';

import 'package:biblioteca_movil/core/notificaciones/avisos_estado.dart';
import 'package:biblioteca_movil/core/notificaciones/servicio_avisos.dart';
import 'package:biblioteca_movil/datos/api/almacen_credenciales.dart';
import 'package:biblioteca_movil/datos/proveedores.dart';
import 'package:biblioteca_movil/main.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shadcn_ui/shadcn_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'apoyo/servidor_simulado.dart';

/// Recorrido de la aplicación con la fuente de datos de verdad, la API, contra un
/// servidor simulado que responde como el backend.
///
/// Es la prueba que verifica que las pantallas, el estado y los repositorios de la API
/// funcionan juntos: cada pieza tiene sus propias pruebas, pero acá se arma la app
/// completa con el cableado real de proveedores.dart.
void main() {
  late ServidorSimulado servidor;

  setUp(() {
    SharedPreferences.setMockInitialValues({});
    initializeDateFormatting('es_AR');
    servidor = ServidorSimulado();
  });

  Future<void> asentar(WidgetTester tester) async {
    await tester.pump();
    for (var paso = 0; paso < 6; paso++) {
      await tester.pump(const Duration(milliseconds: 300));
    }
    await tester.pumpAndSettle();
  }

  Future<void> montar(WidgetTester tester) async {
    await tester.binding.setSurfaceSize(const Size(390, 844));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final preferencias = await SharedPreferences.getInstance();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          preferenciasProvider.overrideWithValue(preferencias),
          fuenteDatosProvider.overrideWithValue(FuenteDatos.api),
          // Lo único simulado: la red y el almacén seguro, que no existen fuera de un
          // dispositivo.
          clienteHttpProvider.overrideWithValue(servidor.cliente),
          almacenCredencialesProvider.overrideWithValue(AlmacenCredencialesEnMemoria()),
          servicioAvisosProvider.overrideWithValue(ServicioAvisosNulo()),
        ],
        child: const AppBiblioteca(),
      ),
    );
    await asentar(tester);
  }

  Future<void> pulsar(WidgetTester tester, Finder finder) async {
    await tester.ensureVisible(finder);
    await tester.pumpAndSettle();
    await tester.tap(finder);
    await asentar(tester);
  }

  Future<void> ingresar(WidgetTester tester) async {
    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));
    await tester.enterText(find.byType(EditableText).at(0), 'lramirez');
    await tester.enterText(find.byType(EditableText).at(1), ServidorSimulado.clave);
    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));
  }

  Future<void> irA(WidgetTester tester, String seccion) => pulsar(
    tester,
    find.descendant(of: find.byType(NavigationBar), matching: find.text(seccion)),
  );

  testWidgets('el visitante ve el catálogo del servidor sin pedir circulación', (tester) async {
    await montar(tester);

    expect(find.text('Redes de Computadoras'), findsOneWidget);
    expect(find.text('Estructuras de Datos y Algoritmos'), findsOneWidget);
    expect(servidor.pedidosA('GET', 'catalogo/libros'), isNotEmpty);
    expect(servidor.pedidosA('GET', 'catalogo/circulacion'), isEmpty);
    // Sin sesión no viaja ningún token.
    expect(servidor.pedidos.every((p) => !p.headers.containsKey('Authorization')), isTrue);
  });

  testWidgets('el socio ingresa y el panel muestra sus datos del servidor', (tester) async {
    await montar(tester);
    await ingresar(tester);

    expect(find.text('Libros en tu poder'), findsOneWidget);
    expect(find.text('1 de 3'), findsOneWidget);
    expect(servidor.pedidosA('GET', 'prestamos'), isNotEmpty);
    // Todo lo protegido viaja con el token emitido al ingresar.
    expect(
      servidor.pedidosA('GET', 'prestamos').first.headers['Authorization'],
      'Bearer ${servidor.tokenVigente}',
    );
  });

  testWidgets('el socio reserva un ejemplar y lo ve en sus reservas', (tester) async {
    await montar(tester);
    await ingresar(tester);
    await irA(tester, 'Catálogo');

    await pulsar(tester, find.text('Redes de Computadoras'));
    expect(find.text('2 disponibles de 2'), findsOneWidget);

    await pulsar(tester, find.text('Reservar un ejemplar'));
    await pulsar(tester, find.text('Confirmar reserva'));

    final alta = jsonDecode(servidor.pedidosA('POST', 'reservas').single.body) as Map<String, dynamic>;
    expect(alta.keys, unorderedEquals(['id_ejemplar', 'fecha_inicio']));
    expect(alta['fecha_inicio'], matches(RegExp(r'^\d{4}-\d{2}-\d{2}$')));

    await irA(tester, 'Reservas');

    expect(find.text('Redes de Computadoras'), findsOneWidget);
  });

  testWidgets('pedir la renovación deja el préstamo en trámite', (tester) async {
    await montar(tester);
    await ingresar(tester);
    await irA(tester, 'Préstamos');

    await pulsar(tester, find.widgetWithText(ShadButton, 'Solicitar renovación'));
    await pulsar(tester, find.widgetWithText(ShadButton, 'Solicitar'));

    expect(servidor.pedidosA('POST', 'prestamos/1/solicitudes-renovacion'), hasLength(1));
    expect(find.text('Renovación solicitada'), findsOneWidget);
  });

  testWidgets('con un préstamo vencido el perfil no dice que puede operar', (tester) async {
    servidor.vencerPrestamo();
    await montar(tester);
    await ingresar(tester);
    await irA(tester, 'Perfil');

    expect(find.text('Tenés 1 préstamo vencido'), findsOneWidget);
    expect(find.textContaining('con normalidad'), findsNothing);
    expect(find.textContaining('se registra una sanción'), findsOneWidget);
  });

  testWidgets('el vencimiento se muestra en hora de la biblioteca', (tester) async {
    await montar(tester);
    await ingresar(tester);
    await irA(tester, 'Préstamos');

    // El servidor manda 18:00 con el desfase de Argentina.
    expect(find.textContaining('18:00'), findsOneWidget);
  });

  testWidgets('si el servidor revoca el token, la sesión se cierra y se explica', (tester) async {
    await montar(tester);
    await ingresar(tester);
    await irA(tester, 'Catálogo');

    // Por ejemplo, cambió la contraseña desde el sistema web.
    servidor.tokenVigente = null;

    await pulsar(tester, find.text('Redes de Computadoras'));

    // El detalle es público: sigue en pantalla, pero ya como visitante.
    expect(find.text('Ingresá para reservar'), findsOneWidget);

    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));

    expect(find.text('Sesión cerrada'), findsOneWidget);
  });

  testWidgets('sin conexión el catálogo lo dice y permite reintentar', (tester) async {
    servidor.sinRed = true;
    await montar(tester);

    expect(find.text('Sin conexión'), findsOneWidget);
    expect(find.text('Redes de Computadoras'), findsNothing);

    servidor.sinRed = false;
    await pulsar(tester, find.text('Reintentar'));

    expect(find.text('Redes de Computadoras'), findsOneWidget);
  });
}
