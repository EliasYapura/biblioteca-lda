import 'dart:io';

import 'package:biblioteca_movil/core/reglas/reglas_biblioteca.dart';
import 'package:biblioteca_movil/datos/api/almacen_credenciales.dart';
import 'package:biblioteca_movil/datos/api/catalogo_repositorio_api.dart';
import 'package:biblioteca_movil/datos/api/cliente_api.dart';
import 'package:biblioteca_movil/datos/api/prestamo_repositorio_api.dart';
import 'package:biblioteca_movil/datos/api/sesion_repositorio_api.dart';
import 'package:biblioteca_movil/datos/modelos/reserva.dart';
import 'package:biblioteca_movil/datos/repositorios/catalogo_repositorio.dart';
import 'package:biblioteca_movil/datos/repositorios/excepciones.dart';
import 'package:flutter_test/flutter_test.dart';

/// Integración contra el backend Laravel **de verdad**.
///
/// Usa los mismos repositorios que la aplicación, sin dobles: lo único que verifica es
/// que el contrato que entiende la app es el que responde el servidor. No corre con la
/// suite normal (`flutter test` sólo mira `test/`), porque necesita un servidor
/// levantado con los datos de demostración recién sembrados. Para no borrar la base de
/// desarrollo, puede ser una base SQLite aparte (README, "Contra el backend real"):
///
/// ```
/// cd backend
/// export DB_CONNECTION=sqlite DB_DATABASE=/tmp/integracion.sqlite SEED_DEMO_PASSWORD=…
/// php artisan migrate:fresh --seed --force
/// php artisan serve --port=8123
///
/// cd mobile
/// API_REAL_URL=http://127.0.0.1:8123/api/v1 API_REAL_CLAVE=<SEED_DEMO_PASSWORD> \
///   flutter test test_integracion/api_real_test.dart
/// ```
///
/// Sin las variables, las pruebas se saltean.
void main() {
  final url = Platform.environment['API_REAL_URL'];
  final clave = Platform.environment['API_REAL_CLAVE'];
  final sinServidor = url == null || clave == null
      ? 'Definir API_REAL_URL y API_REAL_CLAVE para correr contra el backend real.'
      : null;

  late AlmacenCredencialesEnMemoria almacen;
  late ClienteApi api;
  late SesionRepositorioApi sesion;

  setUp(() {
    almacen = AlmacenCredencialesEnMemoria(dispositivo: 'Prueba de integración');
    api = ClienteApi(base: url ?? '', token: almacen.leerToken);
    sesion = SesionRepositorioApi(api, almacen);
  });

  tearDown(() => api.cerrar());

  test('el catálogo público se lee sin token', () async {
    final catalogo = CatalogoRepositorioApi(api);

    final pagina = await catalogo.buscar(const FiltrosCatalogo());
    expect(pagina.libros, isNotEmpty);
    expect(pagina.diasNovedad, greaterThan(0));

    final detalle = await catalogo.obtener(pagina.libros.first.idLibro);
    expect(detalle.titulo, pagina.libros.first.titulo);

    expect(await catalogo.disciplinas(), isNotEmpty);

    final novedades = await catalogo.buscar(
      const FiltrosCatalogo(soloNovedades: true, orden: OrdenCatalogo.masRecientes),
    );
    expect(novedades.libros.every((l) => l.esNovedad), isTrue);
  }, skip: sinServidor);

  test('sin token la circulación se rechaza', () async {
    await expectLater(
      CirculacionRepositorioApi(api).deLibro(1),
      throwsA(isA<SesionVencidaExcepcion>()),
    );
  }, skip: sinServidor);

  test('el personal no puede ingresar a la aplicación', () async {
    await expectLater(
      sesion.ingresar(nombreUsuario: 'admin', password: clave!),
      throwsA(isA<AccesoDenegadoExcepcion>().having((e) => e.codigo, 'codigo', 'solo_socios')),
    );
  }, skip: sinServidor);

  test('una clave equivocada es un error de credenciales', () async {
    await expectLater(
      sesion.ingresar(nombreUsuario: 'valeria.acosta', password: 'otra-clave'),
      throwsA(isA<CredencialesInvalidasExcepcion>()),
    );
  }, skip: sinServidor);

  test('el socio ingresa, consulta, reserva, cancela y sale', () async {
    final abierta = await sesion.ingresar(nombreUsuario: 'valeria.acosta', password: clave!);
    expect(abierta.usuario.nombreUsuario, 'valeria.acosta');
    expect(await almacen.leerToken(), isNotNull);

    // Al reabrir la aplicación, el token sigue valiendo.
    expect((await sesion.restaurar())!.socio.idSocio, abierta.socio.idSocio);

    final prestamos = PrestamoRepositorioApi(api);
    final reservas = ReservaRepositorioApi(api);
    await prestamos.activos();
    await prestamos.historial();
    await prestamos.solicitudes();
    final pendientesAntes = await reservas.pendientes();

    // Un libro con ejemplares libres del que el socio no tenga reserva.
    final catalogo = CatalogoRepositorioApi(api);
    final circulacion = CirculacionRepositorioApi(api);
    final libros = (await catalogo.buscar(const FiltrosCatalogo(soloDisponibles: true))).libros;
    final reservados = {for (final r in pendientesAntes) r.libro.idLibro};
    final libro = libros.firstWhere((l) => !reservados.contains(l.idLibro));

    final detalle = await circulacion.deLibro(libro.idLibro);
    expect(detalle.ejemplares, isNotEmpty);

    final pagina = await circulacion.deLibros([for (final l in libros) l.idLibro]);
    expect(pagina.keys, containsAll([libro.idLibro]));

    final hoy = DateTime.now();
    var retiro = DateTime(hoy.year, hoy.month, hoy.day + 2);
    while (retiro.weekday > DateTime.friday) {
      retiro = retiro.add(const Duration(days: 1));
    }

    final reserva = await reservas.crear(idEjemplar: detalle.ejemplares.first.idEjemplar, fechaRetiro: retiro);
    expect(reserva.reserva.estado, EstadoReserva.pendiente);
    expect(reserva.reserva.fechaInicio, retiro);
    expect(reserva.libro.idLibro, libro.idLibro);

    // Reservar otra vez el mismo libro se rechaza.
    if (detalle.ejemplares.length > 1) {
      await expectLater(
        reservas.crear(idEjemplar: detalle.ejemplares[1].idEjemplar, fechaRetiro: retiro),
        throwsA(isA<ReglaNegocioExcepcion>()),
      );
    }

    expect((await reservas.pendientes()).map((r) => r.reserva.idReserva), contains(reserva.reserva.idReserva));

    await reservas.cancelar(reserva.reserva.idReserva, 'Prueba de integración');
    final historial = await reservas.historial();
    final cancelada = historial.firstWhere((r) => r.reserva.idReserva == reserva.reserva.idReserva);
    expect(cancelada.reserva.estado, EstadoReserva.cancelada);
    expect(cancelada.reserva.motivoCancelacion, 'Prueba de integración');

    // Sin motivo, el servidor registra uno que dice desde dónde se canceló: reconoce a
    // la aplicación por el nombre del token que se pidió al ingresar.
    final otra = await reservas.crear(idEjemplar: detalle.ejemplares.first.idEjemplar, fechaRetiro: retiro);
    await reservas.cancelar(otra.reserva.idReserva, '');
    final sinMotivo = (await reservas.historial()).firstWhere((r) => r.reserva.idReserva == otra.reserva.idReserva);
    expect(sinMotivo.reserva.motivoCancelacion, 'Cancelada por el socio desde la aplicación.');

    final token = await almacen.leerToken();
    await sesion.cerrarSesion();
    expect(await almacen.leerToken(), isNull);

    // El token revocado ya no sirve, aunque alguien lo hubiera copiado.
    final viejo = ClienteApi(base: url!, token: () => token);
    addTearDown(viejo.cerrar);
    await expectLater(PrestamoRepositorioApi(viejo).activos(), throwsA(isA<SesionVencidaExcepcion>()));
  }, skip: sinServidor);

  test('el socio pide la renovación de un préstamo y no puede pedirla dos veces', () async {
    final abierta = await sesion.ingresar(nombreUsuario: 'valeria.acosta', password: clave!);
    addTearDown(sesion.cerrarSesion);
    final prestamos = PrestamoRepositorioApi(api);

    // El préstamo que la aplicación ofrecería renovar. Con los datos recién sembrados
    // siempre hay uno; si la prueba ya corrió, los pedidos quedan pendientes.
    final activos = await prestamos.activos();
    final renovables = activos.where(
      (item) =>
          ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
            item: item,
            socio: abierta.socio,
            prestamosDelSocio: [for (final a in activos) a.prestamo],
          ) ==
          null,
    );
    if (renovables.isEmpty) {
      markTestSkipped('No queda un préstamo sin pedido de renovación: volver a sembrar la base.');
      return;
    }
    final item = renovables.first;

    final solicitud = await prestamos.solicitarRenovacion(item.prestamo.idPrestamo);
    expect(solicitud.idPrestamo, item.prestamo.idPrestamo);
    expect(solicitud.estaPendiente, isTrue);

    // El préstamo no cambia hasta que la biblioteca resuelva, pero ya trae el pedido.
    final actualizado = (await prestamos.activos()).firstWhere((a) => a.prestamo.idPrestamo == item.prestamo.idPrestamo);
    expect(actualizado.tieneSolicitudPendiente, isTrue);
    expect(actualizado.prestamo.fechaVencimiento, item.prestamo.fechaVencimiento);
    expect((await prestamos.solicitudes()).map((s) => s.idSolicitud), contains(solicitud.idSolicitud));

    await expectLater(prestamos.solicitarRenovacion(item.prestamo.idPrestamo), throwsA(isA<ReglaNegocioExcepcion>()));
  }, skip: sinServidor);
}
