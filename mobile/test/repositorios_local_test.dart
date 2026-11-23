import 'package:biblioteca_movil/core/reglas/dias_habiles.dart';
import 'package:biblioteca_movil/core/reglas/reglas_biblioteca.dart';
import 'package:biblioteca_movil/datos/local/base_local.dart';
import 'package:biblioteca_movil/datos/local/catalogo_repositorio_local.dart';
import 'package:biblioteca_movil/datos/local/prestamo_repositorio_local.dart';
import 'package:biblioteca_movil/datos/local/reserva_repositorio_local.dart';
import 'package:biblioteca_movil/datos/local/sesion_repositorio_local.dart';
import 'package:biblioteca_movil/datos/modelos/ejemplar.dart';
import 'package:biblioteca_movil/datos/modelos/libro.dart';
import 'package:biblioteca_movil/datos/modelos/prestamo.dart';
import 'package:biblioteca_movil/datos/modelos/reserva.dart';
import 'package:biblioteca_movil/datos/modelos/solicitud_renovacion.dart';
import 'package:biblioteca_movil/datos/repositorios/catalogo_repositorio.dart';
import 'package:biblioteca_movil/datos/repositorios/excepciones.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Pruebas de la capa de datos de la Etapa 2.
///
/// Las operaciones se ejercitan contra la implementación local, que es la que hoy
/// resuelve el contrato de los repositorios. Cuando en la Etapa 3 entre la
/// implementación que consume la API, estas mismas pruebas sirven de referencia de lo
/// que tiene que seguir cumpliendo.
void main() {
  late BaseLocal base;
  late SesionRepositorioLocal sesion;
  late CatalogoRepositorioLocal catalogo;
  late CirculacionRepositorioLocal circulacion;
  late PrestamoRepositorioLocal prestamos;
  late ReservaRepositorioLocal reservas;

  /// DNI del socio sembrado que todavía no tiene cuenta.
  const dniSinCuenta = '29888777';
  const correoSinCuenta = 'martin.quiroga@ejemplo.test';
  const clave = 'claveDePrueba';

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    final preferencias = await SharedPreferences.getInstance();

    base = BaseLocal.sembrada();
    // Se inyecta la clave de las cuentas sembradas para poder ejercitarlas: en la
    // aplicación llega por `--dart-define=CLAVE_DEMO`.
    sesion = SesionRepositorioLocal(base, preferencias, claveDemo: clave);
    catalogo = CatalogoRepositorioLocal(base);
    circulacion = CirculacionRepositorioLocal(base);
    prestamos = PrestamoRepositorioLocal(base, sesion);
    reservas = ReservaRepositorioLocal(base, sesion);
  });

  /// Ejemplares que se pueden reservar de un libro, según la circulación.
  Future<List<Ejemplar>> ejemplaresDisponibles(int idLibro) async =>
      (await circulacion.deLibro(idLibro)).ejemplares;

  /// Crea una cuenta para el socio sembrado sin cuenta y abre la sesión.
  Future<void> ingresarComoSocioNuevo() async {
    await sesion.registrar(
      dni: dniSinCuenta,
      correo: correoSinCuenta,
      nombreUsuario: 'mquiroga',
      password: clave,
    );
    await sesion.ingresar(nombreUsuario: 'mquiroga', password: clave);
  }

  group('registro', () {
    test('un socio activo sin cuenta puede registrarse e ingresar', () async {
      await ingresarComoSocioNuevo();

      expect(sesion.sesionActual, isNotNull);
      expect(sesion.sesionActual!.socio.dni, dniSinCuenta);
    });

    Future<String?> rechazo(String dni, String correo) async {
      try {
        await sesion.verificarIdentidad(dni: dni, correo: correo);
      } on ReglaNegocioExcepcion catch (e) {
        return e.mensaje;
      }

      return null;
    }

    test('el socio se verifica con DNI y el correo de su ficha', () async {
      expect(await rechazo(dniSinCuenta, correoSinCuenta), isNull);
      // Sin distinguir mayúsculas, igual que el servidor.
      expect(await rechazo(dniSinCuenta, 'Martin.Quiroga@Ejemplo.TEST'), isNull);
    });

    test('con el DNI solo no alcanza: el correo tiene que coincidir', () async {
      expect(await rechazo(dniSinCuenta, 'otra.persona@ejemplo.test'), isNotNull);
    });

    test('un DNI que no existe no habilita el registro', () async {
      expect(await rechazo('11111111', correoSinCuenta), isNotNull);
    });

    test('un socio que ya tiene cuenta no puede registrarse otra vez', () async {
      // Socio 1, sembrado con la cuenta `lramirez`.
      final socio = base.socioPorDni('41222333')!;

      expect(await rechazo(socio.dni, socio.correo), isNotNull);
    });

    test('el mensaje no revela cuál de los casos ocurrió', () async {
      final yaRegistrado = base.socioPorDni('41222333')!;

      final mensajes = {
        await rechazo('11111111', correoSinCuenta),
        await rechazo(dniSinCuenta, 'otra.persona@ejemplo.test'),
        await rechazo(yaRegistrado.dni, yaRegistrado.correo),
      };

      expect(mensajes, hasLength(1));
      expect(mensajes.single, SesionRepositorioLocal.mensajeNoHabilitado);
    });

    test('el registro vuelve a verificar la identidad', () async {
      expect(
        () => sesion.registrar(
          dni: dniSinCuenta,
          correo: 'otra.persona@ejemplo.test',
          nombreUsuario: 'intruso',
          password: clave,
        ),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    });

    test('un nombre de usuario en uso es un error del campo', () async {
      expect(
        () => sesion.registrar(
          dni: dniSinCuenta,
          correo: correoSinCuenta,
          nombreUsuario: 'lramirez',
          password: clave,
        ),
        throwsA(
          isA<ValidacionExcepcion>().having(
            (e) => e.de('nombre_usuario'),
            'error del campo',
            contains('en uso'),
          ),
        ),
      );
    });
  });

  group('ingreso', () {
    test('una contraseña incorrecta no abre la sesión', () async {
      await sesion.registrar(
        dni: dniSinCuenta,
        correo: correoSinCuenta,
        nombreUsuario: 'mquiroga',
        password: clave,
      );

      expect(
        () => sesion.ingresar(
          nombreUsuario: 'mquiroga',
          password: 'otraClave',
        ),
        throwsA(isA<CredencialesInvalidasExcepcion>()),
      );
    });

    test('una cuenta de socio sembrada puede ingresar', () async {
      await sesion.ingresar(nombreUsuario: 'lramirez', password: clave);

      expect(sesion.sesionActual, isNotNull);
      expect(sesion.sesionActual!.socio.idSocio, 1);
    });

    test(
      'una cuenta de personal no puede usar la aplicación, y se le explica por qué',
      () async {
        // La cuenta `admin` existe y la clave es la correcta: lo que la rechaza es
        // el rol, no las credenciales.
        try {
          await sesion.ingresar(nombreUsuario: 'admin', password: clave);
          fail('El administrador no debería poder ingresar.');
        } on AccesoDenegadoExcepcion catch (e) {
          // Mismo código que la API: la pantalla lo trata igual con las dos fuentes.
          expect(e.codigo, 'solo_socios');
          expect(e.mensaje, contains('para socios'));
        }

        expect(sesion.sesionActual, isNull);
      },
    );

    test('la sesión queda guardada y se puede restaurar', () async {
      await ingresarComoSocioNuevo();

      final restaurada = await sesion.restaurar();

      expect(restaurada, isNotNull);
      expect(restaurada!.usuario.nombreUsuario, 'mquiroga');
    });

    test('al cerrar sesión no queda nada que restaurar', () async {
      await ingresarComoSocioNuevo();
      await sesion.cerrarSesion();

      expect(sesion.sesionActual, isNull);
      expect(await sesion.restaurar(), isNull);
    });
  });

  group('catálogo', () {
    test('sin filtros devuelve todos los libros activos', () async {
      final resultado = await catalogo.buscar(const FiltrosCatalogo());

      expect(resultado.libros, isNotEmpty);
      expect(resultado.total, base.libros.where((l) => l.activo).length);
    });

    test('la búsqueda encuentra por título', () async {
      final resultado = await catalogo.buscar(
        const FiltrosCatalogo(texto: 'algoritmos'),
      );

      expect(resultado.libros, isNotEmpty);
      expect(
        resultado.libros.every(
          (l) => l.titulo.toLowerCase().contains('algoritmos'),
        ),
        isTrue,
      );
    });

    test('la búsqueda encuentra por autor y por ISBN', () async {
      final libro = base.libros.first;

      expect(
        (await catalogo.buscar(FiltrosCatalogo(texto: libro.autor))).libros,
        isNotEmpty,
      );
      expect(
        (await catalogo.buscar(FiltrosCatalogo(texto: libro.isbn))).libros,
        isNotEmpty,
      );
    });

    test('el filtro por disciplina deja sólo esa disciplina', () async {
      final resultado = await catalogo.buscar(
        const FiltrosCatalogo(disciplina: 'Matemática'),
      );

      expect(resultado.libros, isNotEmpty);
      expect(
        resultado.libros.every((l) => l.disciplina == 'Matemática'),
        isTrue,
      );
    });

    test('el filtro de disponibles excluye los libros sin ejemplares libres',
        () async {
      final resultado = await catalogo.buscar(
        const FiltrosCatalogo(soloDisponibles: true),
      );

      expect(resultado.libros.every((l) => l.disponible), isTrue);
    });

    test('las novedades son los libros dados de alta dentro del plazo', () async {
      final resultado = await catalogo.buscar(
        const FiltrosCatalogo(soloNovedades: true),
      );
      final limite = DateTime.now().subtract(
        const Duration(days: CatalogoRepositorioLocal.diasNovedad),
      );

      expect(resultado.libros, isNotEmpty);
      expect(resultado.diasNovedad, CatalogoRepositorioLocal.diasNovedad);
      expect(
        resultado.libros.every((l) => l.esNovedad && !l.fechaAlta.isBefore(limite)),
        isTrue,
      );
      expect(resultado.total, lessThan(base.libros.length));
    });

    test('el filtro de destacados deja sólo los destacados', () async {
      final resultado = await catalogo.buscar(
        const FiltrosCatalogo(soloDestacados: true),
      );

      expect(resultado.libros, isNotEmpty);
      expect(resultado.libros.every((l) => l.destacado), isTrue);
    });

    test('ordena por título y por fecha de ingreso, en los dos sentidos', () async {
      Future<List<Libro>> ordenados(OrdenCatalogo orden) async =>
          (await catalogo.buscar(FiltrosCatalogo(orden: orden))).libros;

      final az = await ordenados(OrdenCatalogo.tituloAscendente);
      final za = await ordenados(OrdenCatalogo.tituloDescendente);
      final recientes = await ordenados(OrdenCatalogo.masRecientes);

      expect(az.map((l) => l.titulo).toList(), [
        ...az.map((l) => l.titulo).toList()..sort(),
      ]);
      expect(za.map((l) => l.idLibro), az.reversed.map((l) => l.idLibro));
      for (var i = 1; i < recientes.length; i++) {
        expect(
          recientes[i - 1].fechaAlta.isBefore(recientes[i].fechaAlta),
          isFalse,
        );
      }
    });

    test('pagina los resultados sin repetir libros', () async {
      final activos = base.libros.where((l) => l.activo).length;
      final paginas =
          (activos / CatalogoRepositorio.porPagina).ceil().clamp(1, 1 << 20);

      final vistos = <int>[];
      for (var pagina = 1; pagina <= paginas; pagina++) {
        final resultado = await catalogo.buscar(
          const FiltrosCatalogo(),
          pagina: pagina,
        );
        expect(resultado.ultimaPagina, paginas);
        expect(resultado.hayMas, pagina < paginas);
        vistos.addAll(resultado.libros.map((l) => l.idLibro));
      }

      expect(vistos, hasLength(activos));
      expect(vistos.toSet(), hasLength(activos));
    });

    test('el listado público no trae circulación, sólo si hay disponibles',
        () async {
      final libro = await catalogo.obtener(1);

      // El libro 1 tiene 3 ejemplares y uno está prestado en los datos sembrados.
      expect(libro.disponible, isTrue);
      expect(libro.descripcion, isNotNull);
    });

    test('un libro inexistente lanza NoEncontradoExcepcion', () async {
      expect(
        () => catalogo.obtener(9999),
        throwsA(isA<NoEncontradoExcepcion>()),
      );
    });
  });

  group('circulación', () {
    test('se calcula sobre los ejemplares reales', () async {
      // El libro 1 tiene 3 ejemplares y uno está prestado en los datos sembrados.
      final datos = await circulacion.deLibro(1);

      expect(datos.totalEjemplares, 3);
      expect(datos.ejemplaresDisponibles, 2);
      expect(datos.ejemplares, hasLength(2));
      expect(datos.ejemplares.every((e) => e.estaDisponible), isTrue);
    });

    /// Deja el único ejemplar del libro 9 prestado, con el vencimiento indicado.
    void prestarElUnicoEjemplarDelLibro9({required DateTime vence}) {
      final ejemplar = base.ejemplaresDeLibro(9).first;
      base.actualizarEjemplar(
        ejemplar.copiarCon(estado: EstadoEjemplar.prestado),
      );
      base.prestamos.add(
        Prestamo(
          idPrestamo: 900,
          idSocio: 1,
          idEjemplar: ejemplar.idEjemplar,
          tipo: TipoPrestamo.normal,
          fechaRetiro: DateTime.now().subtract(const Duration(days: 10)),
          fechaVencimiento: vence,
          estado: EstadoPrestamo.activo,
        ),
      );
    }

    test('sin ejemplares libres informa la próxima devolución', () async {
      final vence = DateTime.now().add(const Duration(days: 4));
      prestarElUnicoEjemplarDelLibro9(vence: vence);

      final datos = await circulacion.deLibro(9);

      expect(datos.hayDisponibles, isFalse);
      expect(datos.proximaDevolucion, vence);
      expect((await catalogo.obtener(9)).disponible, isFalse);
    });

    test(
      'con el préstamo vencido no se anuncia ninguna fecha de devolución',
      () async {
        // El ejemplar debería haber vuelto y no volvió: no se sabe cuándo
        // estará, así que anunciar su vencimiento sería prometer una fecha que
        // ya pasó.
        prestarElUnicoEjemplarDelLibro9(
          vence: DateTime.now().subtract(const Duration(days: 6)),
        );

        final datos = await circulacion.deLibro(9);

        expect(datos.hayDisponibles, isFalse);
        expect(datos.proximaDevolucion, isNull);
      },
    );

    test(
      'entre varios ejemplares se anuncia el próximo que vuelve en término',
      () async {
        // El libro 1 tiene tres ejemplares: uno ya prestado por los datos
        // sembrados y los otros dos se prestan acá, uno vencido y uno al día.
        final libres = base
            .ejemplaresDeLibro(1)
            .where((e) => e.estaDisponible)
            .toList();
        final enTermino = DateTime.now().add(const Duration(days: 3));

        for (final (indice, ejemplar) in libres.indexed) {
          base.actualizarEjemplar(
            ejemplar.copiarCon(estado: EstadoEjemplar.prestado),
          );
          base.prestamos.add(
            Prestamo(
              idPrestamo: 910 + indice,
              idSocio: 1,
              idEjemplar: ejemplar.idEjemplar,
              tipo: TipoPrestamo.normal,
              fechaRetiro: DateTime.now().subtract(const Duration(days: 12)),
              fechaVencimiento: indice == 0
                  ? DateTime.now().subtract(const Duration(days: 8))
                  : enTermino,
              estado: EstadoPrestamo.activo,
            ),
          );
        }

        final datos = await circulacion.deLibro(1);

        expect(datos.hayDisponibles, isFalse);
        expect(datos.proximaDevolucion, enTermino);
      },
    );

    test('la consulta de varios libros omite los inexistentes y el detalle',
        () async {
      final datos = await circulacion.deLibros([1, 2, 9999]);

      expect(datos.keys, unorderedEquals([1, 2]));
      expect(datos[1]!.ejemplares, isEmpty);
      expect(datos[1]!.ejemplaresDisponibles, 2);
    });
  });

  group('reservas', () {
    setUp(ingresarComoSocioNuevo);

    test('se puede reservar un ejemplar disponible', () async {
      final disponibles = await ejemplaresDisponibles(2);
      final manana = _manana();

      final reserva = await reservas.crear(
        idEjemplar: disponibles.first.idEjemplar,
        fechaRetiro: manana,
      );

      expect(reserva.reserva.estado, EstadoReserva.pendiente);
      expect(reserva.reserva.fechaInicio, manana);
      expect(await reservas.pendientes(), hasLength(1));
    });

    test('al reservar, el ejemplar deja de estar disponible', () async {
      final disponibles = await ejemplaresDisponibles(2);
      final idEjemplar = disponibles.first.idEjemplar;

      await reservas.crear(idEjemplar: idEjemplar, fechaRetiro: _manana());

      final despues = await ejemplaresDisponibles(2);
      expect(despues.map((e) => e.idEjemplar), isNot(contains(idEjemplar)));
    });

    test('la fecha de retiro no puede ser hoy', () async {
      final disponibles = await ejemplaresDisponibles(2);

      expect(
        () => reservas.crear(
          idEjemplar: disponibles.first.idEjemplar,
          fechaRetiro: DateTime.now(),
        ),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    });

    test('no se puede reservar dos veces el mismo libro', () async {
      final disponibles = await ejemplaresDisponibles(2);

      await reservas.crear(
        idEjemplar: disponibles.first.idEjemplar,
        fechaRetiro: _manana(),
      );

      expect(
        () => reservas.crear(
          idEjemplar: disponibles.last.idEjemplar,
          fechaRetiro: _manana(),
        ),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    });

    test('al cancelar, el ejemplar vuelve a estar disponible', () async {
      final disponibles = await ejemplaresDisponibles(2);
      final idEjemplar = disponibles.first.idEjemplar;

      final reserva = await reservas.crear(
        idEjemplar: idEjemplar,
        fechaRetiro: _manana(),
      );

      await reservas.cancelar(reserva.reserva.idReserva, 'Ya no la necesito');

      expect(await reservas.pendientes(), isEmpty);
      expect(
        (await ejemplaresDisponibles(2)).map((e) => e.idEjemplar),
        contains(idEjemplar),
      );
    });

    test('la cancelación queda registrada con su motivo', () async {
      final disponibles = await ejemplaresDisponibles(2);

      final reserva = await reservas.crear(
        idEjemplar: disponibles.first.idEjemplar,
        fechaRetiro: _manana(),
      );

      await reservas.cancelar(reserva.reserva.idReserva, 'Conseguí el libro');

      final historial = await reservas.historial();
      final cancelada = historial.firstWhere(
        (r) => r.reserva.idReserva == reserva.reserva.idReserva,
      );

      expect(cancelada.reserva.estado, EstadoReserva.cancelada);
      expect(cancelada.reserva.motivoCancelacion, 'Conseguí el libro');
      expect(cancelada.reserva.fechaCancelacion, isNotNull);
    });

    test('el historial va de la última reserva cerrada a la primera', () async {
      // Igual que la API: cuenta cuándo se retiró o se canceló, no cuándo se pidió.
      final idSocio = sesion.sesionActual!.socio.idSocio;
      DateTime hace(int dias) =>
          DateTime.now().subtract(Duration(days: dias));
      Reserva cerrada(
        int id,
        int idLibro, {
        required DateTime creada,
        DateTime? retirada,
        DateTime? cancelada,
      }) => Reserva(
        idReserva: id,
        idSocio: idSocio,
        idEjemplar: base.ejemplaresDeLibro(idLibro).first.idEjemplar,
        fechaInicio: creada,
        fechaFin: creada,
        estado: retirada != null
            ? EstadoReserva.ejecutada
            : EstadoReserva.cancelada,
        fechaCreacion: creada,
        fechaRetiro: retirada,
        fechaCancelacion: cancelada,
      );

      // La 900 se pidió antes, pero se cerró después.
      base.reservas
        ..add(cerrada(900, 1, creada: hace(10), cancelada: hace(1)))
        ..add(cerrada(901, 2, creada: hace(5), retirada: hace(4)));

      expect(
        (await reservas.historial()).map((r) => r.reserva.idReserva),
        [900, 901],
      );
    });

    test('no se puede cancelar una reserva de otro socio', () async {
      // La reserva 1 de los datos sembrados pertenece al socio 1.
      expect(
        () => reservas.cancelar(1, 'Motivo cualquiera'),
        throwsA(isA<NoEncontradoExcepcion>()),
      );
    });
  });

  group('préstamos y renovación', () {
    /// Agrega un préstamo activo del socio que tiene la sesión abierta.
    ///
    /// Se arma acá en lugar de usar los préstamos sembrados del socio 1 para no
    /// depender de `CLAVE_DEMO`, que es un dato de ejecución y no de la prueba.
    Prestamo prestamoDelSocioEnSesion({
      required int idPrestamo,
      required int idEjemplar,
      bool renovado = false,
    }) {
      final retiro = DateTime.now().subtract(const Duration(days: 3));
      final prestamo = Prestamo(
        idPrestamo: idPrestamo,
        idSocio: sesion.sesionActual!.socio.idSocio,
        idEjemplar: idEjemplar,
        tipo: TipoPrestamo.normal,
        fechaRetiro: retiro,
        fechaVencimiento: DiasHabiles.calcularFechaVencimiento(retiro),
        renovado: renovado,
        estado: EstadoPrestamo.activo,
      );

      base.prestamos.add(prestamo);

      return prestamo;
    }

    setUp(ingresarComoSocioNuevo);

    test('sólo se listan los préstamos del socio en sesión', () async {
      prestamoDelSocioEnSesion(idPrestamo: 500, idEjemplar: 12);

      final activos = await prestamos.activos();

      expect(activos, hasLength(1));
      expect(activos.first.prestamo.idPrestamo, 500);
    });

    test('solicitar la renovación no renueva el préstamo', () async {
      final original = prestamoDelSocioEnSesion(
        idPrestamo: 501,
        idEjemplar: 12,
      );

      final solicitud = await prestamos.solicitarRenovacion(
        original.idPrestamo,
      );

      expect(solicitud.estado, EstadoSolicitud.pendiente);

      // Lo esencial de la corrección: el préstamo queda igual hasta que la
      // biblioteca apruebe el pedido.
      final activos = await prestamos.activos();
      final despues = activos
          .firstWhere((p) => p.prestamo.idPrestamo == original.idPrestamo)
          .prestamo;

      expect(despues.renovado, isFalse);
      expect(despues.fechaVencimiento, original.fechaVencimiento);
    });

    test('el préstamo queda marcado con su solicitud pendiente', () async {
      prestamoDelSocioEnSesion(idPrestamo: 505, idEjemplar: 12);

      await prestamos.solicitarRenovacion(505);

      final item = (await prestamos.activos()).single;
      expect(item.tieneSolicitudPendiente, isTrue);
      expect(item.solicitud!.idPrestamo, 505);
    });

    test('no se puede pedir dos veces el mismo préstamo', () async {
      prestamoDelSocioEnSesion(idPrestamo: 506, idEjemplar: 12);
      await prestamos.solicitarRenovacion(506);

      expect(
        () => prestamos.solicitarRenovacion(506),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    });

    test('un préstamo ya renovado no se puede solicitar', () async {
      final yaRenovado = prestamoDelSocioEnSesion(
        idPrestamo: 502,
        idEjemplar: 12,
        renovado: true,
      );

      expect(
        () => prestamos.solicitarRenovacion(yaRenovado.idPrestamo),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    });

    test('no se puede solicitar sobre el préstamo de otro socio', () async {
      // El préstamo 1 pertenece al socio 1.
      expect(
        () => prestamos.solicitarRenovacion(1),
        throwsA(isA<NoEncontradoExcepcion>()),
      );
    });

    test('los préstamos activos ocupan cupo para reservar', () async {
      prestamoDelSocioEnSesion(idPrestamo: 503, idEjemplar: 12);
      prestamoDelSocioEnSesion(idPrestamo: 504, idEjemplar: 13);

      final disponibles = await ejemplaresDisponibles(2);

      // Dos préstamos activos más esta reserva llegan justo al límite de 3.
      await reservas.crear(
        idEjemplar: disponibles.first.idEjemplar,
        fechaRetiro: _manana(),
      );

      // Una segunda reserva de otro libro ya lo superaría.
      final otros = await ejemplaresDisponibles(5);
      expect(
        () => reservas.crear(
          idEjemplar: otros.first.idEjemplar,
          fechaRetiro: _manana(),
        ),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    });
  });

  group('escenario sembrado del socio con datos', () {
    setUp(() async {
      await sesion.ingresar(nombreUsuario: 'lramirez', password: clave);
    });

    test('tiene dos préstamos activos y dos devueltos', () async {
      expect(await prestamos.activos(), hasLength(2));
      expect(await prestamos.historial(), hasLength(2));
    });

    test('uno de los activos se puede renovar y el otro no', () async {
      final activos = await prestamos.activos();
      final socio = sesion.sesionActual!.socio;
      final todos = activos.map((d) => d.prestamo).toList();

      final motivos = activos
          .map(
            (d) => ReglasBiblioteca.motivoNoRenovable(
              prestamo: d.prestamo,
              socio: socio,
              prestamosDelSocio: todos,
            ),
          )
          .toList();

      expect(motivos.where((m) => m == null), hasLength(1));
      expect(motivos.whereType<String>(), hasLength(1));
    });

    test('tiene una reserva cancelada en el historial', () async {
      final historial = await reservas.historial();

      expect(historial, hasLength(1));
      expect(historial.first.reserva.estado, EstadoReserva.cancelada);
      expect(await reservas.pendientes(), isEmpty);
    });

    test('los ejemplares prestados no figuran como disponibles', () async {
      final activos = await prestamos.activos();

      for (final prestamo in activos) {
        final disponibles = await ejemplaresDisponibles(
          prestamo.libro.idLibro,
        );

        expect(
          disponibles.map((e) => e.idEjemplar),
          isNot(contains(prestamo.ejemplar.idEjemplar)),
        );
      }
    });
  });

  group('aislamiento entre socios', () {
    test('sin sesión abierta no se pueden consultar préstamos', () async {
      expect(
        () => prestamos.activos(),
        throwsA(isA<NoEncontradoExcepcion>()),
      );
    });

    test('cada socio ve solamente sus propias reservas', () async {
      await ingresarComoSocioNuevo();

      // El socio 1 tiene una reserva cancelada sembrada; el socio nuevo, ninguna.
      expect(await reservas.historial(), isEmpty);
    });
  });
}

DateTime _manana() {
  final hoy = DateTime.now();

  return DateTime(hoy.year, hoy.month, hoy.day + 1);
}
