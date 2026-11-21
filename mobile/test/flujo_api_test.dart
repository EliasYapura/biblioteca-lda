import 'dart:convert';

import 'package:biblioteca_movil/core/notificaciones/avisos_estado.dart';
import 'package:biblioteca_movil/core/notificaciones/servicio_avisos.dart';
import 'package:biblioteca_movil/core/tema/boton_tema.dart';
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

  Future<void> montar(WidgetTester tester, {AlmacenCredenciales? almacen}) async {
    await tester.binding.setSurfaceSize(const Size(390, 844));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    final preferencias = await SharedPreferences.getInstance();

    await tester.pumpWidget(
      ProviderScope(
        // Una montura nueva es una aplicación recién abierta: sin estado de la anterior.
        key: UniqueKey(),
        retry: sinReintentosAutomaticos,
        overrides: [
          preferenciasProvider.overrideWithValue(preferencias),
          fuenteDatosProvider.overrideWithValue(FuenteDatos.api),
          // Lo único simulado: la red y el almacén seguro, que no existen fuera de un
          // dispositivo.
          clienteHttpProvider.overrideWithValue(servidor.cliente),
          almacenCredencialesProvider.overrideWithValue(almacen ?? AlmacenCredencialesEnMemoria()),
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

  Future<void> ingresar(WidgetTester tester, {String usuario = 'lramirez'}) async {
    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));
    await tester.enterText(find.byType(EditableText).at(0), usuario);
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

    expect(find.text('Libros en su poder'), findsOneWidget);
    expect(find.text('1 de 3'), findsOneWidget);
    expect(servidor.pedidosA('GET', 'prestamos'), isNotEmpty);
    // Todo lo protegido viaja con el token emitido al ingresar.
    expect(
      servidor.pedidosA('GET', 'prestamos').first.headers['Authorization'],
      'Bearer ${servidor.tokenVigente}',
    );
  });

  testWidgets('sin sesión se puede pasar al modo oscuro desde el catálogo y el ingreso', (tester) async {
    await montar(tester);
    final botonTema = find.byType(BotonTema);

    expect(botonTema, findsOneWidget);
    expect(find.descendant(of: botonTema, matching: find.byIcon(LucideIcons.moon)), findsOneWidget);

    await pulsar(tester, botonTema);
    expect(find.descendant(of: botonTema, matching: find.byIcon(LucideIcons.sun)), findsOneWidget);

    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));
    expect(find.byType(BotonTema), findsOneWidget);
  });

  testWidgets('el ojo muestra y vuelve a ocultar la contraseña al ingresar', (tester) async {
    await montar(tester);
    await pulsar(tester, find.widgetWithText(ShadButton, 'Ingresar'));
    await tester.enterText(find.byType(EditableText).at(1), ServidorSimulado.clave);
    await tester.pump();

    EditableText campo() => tester.widget<EditableText>(find.byType(EditableText).at(1));
    expect(campo().obscureText, isTrue);

    await pulsar(tester, find.byIcon(LucideIcons.eye));
    expect(campo().obscureText, isFalse);

    await pulsar(tester, find.byIcon(LucideIcons.eyeOff));
    expect(campo().obscureText, isTrue);
  });

  testWidgets('al cambiar de cuenta no se ven los datos del socio anterior', (tester) async {
    await montar(tester);
    await ingresar(tester);
    expect(find.text('1 de 3'), findsOneWidget);

    await irA(tester, 'Perfil');
    await pulsar(tester, find.widgetWithText(ShadButton, 'Cerrar sesión'));
    await ingresar(tester, usuario: ServidorSimulado.otroUsuario);

    expect(find.text('Hola, Julieta'), findsOneWidget);
    expect(find.text('0 de 3'), findsOneWidget);
    expect(find.text('Próximo vencimiento'), findsNothing);

    await irA(tester, 'Préstamos');
    expect(find.text('Estructuras de Datos y Algoritmos'), findsNothing);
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

    expect(find.text('Tiene 1 préstamo vencido'), findsOneWidget);
    expect(find.textContaining('con normalidad'), findsNothing);
    expect(find.textContaining('se registra una sanción'), findsOneWidget);
  });

  testWidgets('una renovación rechazada muestra el motivo y no se puede volver a pedir', (tester) async {
    servidor.rechazarRenovacion('Hay otro socio esperando este libro.');
    await montar(tester);
    await ingresar(tester);
    await irA(tester, 'Préstamos');

    expect(find.text('Renovación rechazada'), findsOneWidget);
    expect(find.text('Hay otro socio esperando este libro.'), findsOneWidget);
    expect(find.textContaining('ya rechazó la renovación'), findsOneWidget);
    expect(find.widgetWithText(ShadButton, 'Solicitar renovación'), findsNothing);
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
    expect(find.text('Ingrese para reservar'), findsOneWidget);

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

  group('sin conexión', () {
    final barra = find.byType(NavigationBar);

    Future<void> deslizarParaActualizar(WidgetTester tester) async {
      await tester.fling(find.byType(RefreshIndicator), const Offset(0, 400), 1000);
      await asentar(tester);
    }

    testWidgets('el panel lo dice en lugar del error técnico y permite reintentar', (tester) async {
      await montar(tester);
      servidor.sinRespuestaEn.add('prestamos');
      await ingresar(tester);

      expect(find.text('Sin conexión'), findsOneWidget);
      expect(find.textContaining('No pudimos conectarnos'), findsOneWidget);
      expect(find.textContaining('Excepcion'), findsNothing);

      servidor.sinRespuestaEn.clear();
      await pulsar(tester, find.text('Reintentar'));

      expect(find.text('Libros en su poder'), findsOneWidget);
    });

    testWidgets('el historial que no cargó se puede reintentar', (tester) async {
      await montar(tester);
      await ingresar(tester);
      servidor.sinRed = true;
      await irA(tester, 'Préstamos');
      await pulsar(tester, find.text('Historial'));

      expect(find.text('Sin conexión'), findsOneWidget);

      servidor.sinRed = false;
      await pulsar(tester, find.text('Reintentar'));

      expect(find.text('Todavía no devolvió ningún libro'), findsOneWidget);
    });

    testWidgets('al actualizar sin red se conservan los préstamos ya cargados', (tester) async {
      await montar(tester);
      await ingresar(tester);
      await irA(tester, 'Préstamos');
      servidor.sinRed = true;

      await deslizarParaActualizar(tester);

      // El socio sigue viendo cuándo vence lo que tiene, y un aviso dice por qué no se
      // actualizó.
      expect(find.text('Estructuras de Datos y Algoritmos'), findsOneWidget);
      expect(find.text('Sin conexión'), findsOneWidget);
    });

    testWidgets('pedir la renovación sin red lo avisa y permite volver a intentar', (tester) async {
      await montar(tester);
      await ingresar(tester);
      await irA(tester, 'Préstamos');
      servidor.sinRed = true;

      await pulsar(tester, find.widgetWithText(ShadButton, 'Solicitar renovación'));
      await pulsar(tester, find.widgetWithText(ShadButton, 'Solicitar'));

      expect(find.text('Sin conexión'), findsOneWidget);
      final boton = tester.widget<ShadButton>(find.widgetWithText(ShadButton, 'Solicitar renovación'));
      expect(boton.onPressed, isNotNull);
    });

    testWidgets('al abrir sin red conserva la sesión y la recupera cuando vuelve', (tester) async {
      await montar(tester);
      await ingresar(tester);
      final token = servidor.tokenVigente!;

      // Se cierra la aplicación y se vuelve a abrir sin conexión.
      servidor.sinRed = true;
      await montar(tester, almacen: AlmacenCredencialesEnMemoria(tokenInicial: token));

      expect(barra, findsNothing);
      expect(find.text('Su sesión sigue guardada'), findsOneWidget);

      servidor.sinRed = false;
      await pulsar(tester, find.text('Recuperar sesión'));

      expect(barra, findsOneWidget);
      expect(find.text('Su sesión sigue guardada'), findsNothing);
      expect(servidor.pedidosA('POST', 'sesiones'), hasLength(1), reason: 'Sin volver a ingresar.');
    });

    testWidgets('si la sesión guardada ya no vale, lleva al ingreso y lo explica', (tester) async {
      servidor.sinRed = true;
      await montar(tester, almacen: AlmacenCredencialesEnMemoria(tokenInicial: '9|revocado'));

      servidor.sinRed = false;
      await pulsar(tester, find.text('Recuperar sesión'));

      expect(find.text('Sesión cerrada'), findsOneWidget);
    });
  });

  testWidgets('un rechazo del servidor se muestra y vuelve a consultar los préstamos', (tester) async {
    await montar(tester);
    await ingresar(tester);
    await irA(tester, 'Préstamos');
    // La biblioteca lo sancionó después de que abrió la aplicación.
    servidor.sancionado = true;
    final consultasPrevias = servidor.pedidosA('GET', 'prestamos').length;

    await pulsar(tester, find.widgetWithText(ShadButton, 'Solicitar renovación'));
    await pulsar(tester, find.widgetWithText(ShadButton, 'Solicitar'));

    expect(find.text('No se pudo solicitar'), findsOneWidget);
    expect(find.textContaining('sancionado'), findsOneWidget);
    expect(servidor.pedidosA('GET', 'prestamos').length, greaterThan(consultasPrevias));
  });

  testWidgets('deslizar hacia abajo trae la cuenta al día', (tester) async {
    await montar(tester);
    await ingresar(tester);
    final previas = servidor.pedidosA('GET', 'cuenta').length;

    await tester.fling(find.byType(RefreshIndicator), const Offset(0, 400), 1000);
    await asentar(tester);

    expect(servidor.pedidosA('GET', 'cuenta').length, previas + 1);
    expect(find.text('Libros en su poder'), findsOneWidget);
  });
}
