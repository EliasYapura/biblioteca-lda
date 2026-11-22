import 'package:biblioteca_movil/core/reglas/reglas_biblioteca.dart';
import 'package:biblioteca_movil/datos/modelos/ejemplar.dart';
import 'package:biblioteca_movil/datos/modelos/libro.dart';
import 'package:biblioteca_movil/datos/modelos/prestamo.dart';
import 'package:biblioteca_movil/datos/modelos/socio.dart';
import 'package:biblioteca_movil/datos/modelos/solicitud_renovacion.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';

/// Suspensión por sanciones acumuladas y renovación con aprobación.
///
/// Corrección sobre la Etapa 2. La aplicación replica estas reglas para anticiparle al
/// socio qué puede hacer; la decisión sigue siendo del servidor.
void main() {
  // Los mensajes de suspensión incluyen la fecha formateada.
  setUpAll(() => initializeDateFormatting('es_AR'));

  final ahora = DateTime(2026, 3, 10, 10);

  group('estado de la cuenta', () {
    test('una suspensión futura está vigente', () {
      final socio = _socio(suspendidoHasta: DateTime(2026, 3, 25));

      expect(socio.suspensionVigente(ahora), isTrue);
    });

    test('una suspensión ya cumplida no está vigente', () {
      final socio = _socio(suspendidoHasta: DateTime(2026, 3, 1));

      expect(socio.suspensionVigente(ahora), isFalse);
    });

    test('cumplida la suspensión, el contador de sanciones queda en cero', () {
      final socio = _socio(
        sancionesAcumuladas: 3,
        suspendidoHasta: DateTime(2026, 3, 1),
      );

      expect(socio.sancionesVigentes(ahora), 0);
    });

    test('con la suspensión vigente el contador se mantiene', () {
      final socio = _socio(
        sancionesAcumuladas: 3,
        suspendidoHasta: DateTime(2026, 3, 25),
      );

      expect(socio.sancionesVigentes(ahora), 3);
    });

    test('informa los días que faltan para que termine', () {
      final socio = _socio(suspendidoHasta: DateTime(2026, 3, 18));

      expect(socio.diasDeSuspensionRestantes(ahora), 8);
    });

    test('sin suspensión no quedan días', () {
      expect(_socio().diasDeSuspensionRestantes(ahora), 0);
    });
  });

  group('impedimentos por suspensión', () {
    test('un socio suspendido no puede pedir prestado', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        socio: _socio(
          sancionado: true,
          sancionesAcumuladas: 3,
          suspendidoHasta: DateTime(2026, 3, 25),
        ),
        ejemplar: _ejemplar(),
        prestamosDelSocio: const [],
        momento: ahora,
      );

      expect(motivos, hasLength(1));
      expect(motivos.single, contains('suspendida'));
      expect(motivos.single, contains('25/03/2026'));
    });

    test('un socio suspendido no puede reservar', () {
      final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
        socio: _socio(
          sancionado: true,
          sancionesAcumuladas: 3,
          suspendidoHasta: DateTime(2026, 3, 25),
        ),
        ejemplar: _ejemplar(),
        idLibro: 1,
        prestamosDelSocio: const [],
        reservasDelSocio: const [],
        momento: ahora,
      );

      expect(motivos.single, contains('suspendida'));
    });

    test('la suspensión reemplaza al aviso de sanción, no se duplican', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        socio: _socio(
          sancionado: true,
          sancionesAcumuladas: 3,
          suspendidoHasta: DateTime(2026, 3, 25),
        ),
        ejemplar: _ejemplar(),
        prestamosDelSocio: const [],
        momento: ahora,
      );

      expect(
        motivos.where((m) => m.contains('sancionado')),
        isEmpty,
        reason: 'Suspendido y sancionado a la vez diría dos veces lo mismo.',
      );
    });

    test('cumplida la suspensión vuelve a poder operar', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        // La suspensión terminó: el servidor ya habrá saldado el contador.
        socio: _socio(suspendidoHasta: DateTime(2026, 3, 1)),
        ejemplar: _ejemplar(),
        prestamosDelSocio: const [],
        momento: ahora,
      );

      expect(motivos, isEmpty);
    });
  });

  group('solicitud de renovación', () {
    test('un préstamo renovable se puede solicitar', () {
      final item = _item();

      final motivo = ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
        item: item,
        socio: _socio(),
        prestamosDelSocio: [item.prestamo],
        momento: ahora,
      );

      expect(motivo, isNull);
    });

    test('con un pedido pendiente no se puede volver a solicitar', () {
      final item = _item(conSolicitudPendiente: true);

      final motivo = ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
        item: item,
        socio: _socio(),
        prestamosDelSocio: [item.prestamo],
        momento: ahora,
      );

      expect(motivo, contains('ya está pedida'));
    });

    test('después de un rechazo no se puede volver a solicitar', () {
      final item = _item(conSolicitudRechazada: true);

      final motivo = ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
        item: item,
        socio: _socio(),
        prestamosDelSocio: [item.prestamo],
        momento: ahora,
      );

      expect(motivo, contains('ya rechazó'));
    });

    test('un socio suspendido no puede solicitar', () {
      final item = _item();

      final motivo = ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
        item: item,
        socio: _socio(
          sancionado: true,
          sancionesAcumuladas: 3,
          suspendidoHasta: DateTime(2026, 3, 25),
        ),
        prestamosDelSocio: [item.prestamo],
        momento: ahora,
      );

      expect(motivo, contains('suspendida'));
    });

    test('un préstamo ya renovado no se puede solicitar', () {
      final item = _item(renovado: true);

      final motivo = ReglasBiblioteca.motivoNoPuedeSolicitarRenovacion(
        item: item,
        socio: _socio(),
        prestamosDelSocio: [item.prestamo],
        momento: ahora,
      );

      expect(motivo, contains('ya fue renovado'));
    });

    test('el pedido pendiente se reconoce desde el préstamo', () {
      expect(_item().tieneSolicitudPendiente, isFalse);
      expect(_item(conSolicitudPendiente: true).tieneSolicitudPendiente, isTrue);
    });
  });
}

// --- Datos de prueba ------------------------------------------------------------

Socio _socio({
  bool sancionado = false,
  int sancionesAcumuladas = 0,
  DateTime? suspendidoHasta,
}) => Socio(
  idSocio: 1,
  apellido: 'Prueba',
  nombres: 'Socio',
  dni: '40000000',
  domicilio: 'Calle Falsa 123',
  localidad: 'Caleta Olivia',
  provincia: 'Santa Cruz',
  telefono: '297 000 0000',
  correo: 'socio@ejemplo.test',
  tipo: TipoSocio.alumno,
  sancionado: sancionado,
  sancionesAcumuladas: sancionesAcumuladas,
  suspendidoHasta: suspendidoHasta,
  fechaAlta: DateTime(2025),
);

Ejemplar _ejemplar() => Ejemplar(
  idEjemplar: 1,
  idLibro: 1,
  codigoEjemplar: 'TST-001',
  estado: EstadoEjemplar.disponible,
  fechaAlta: DateTime(2025),
);

PrestamoDetallado _item({
  bool renovado = false,
  bool conSolicitudPendiente = false,
  bool conSolicitudRechazada = false,
}) => PrestamoDetallado(
  prestamo: Prestamo(
    idPrestamo: 1,
    idSocio: 1,
    idEjemplar: 1,
    tipo: TipoPrestamo.normal,
    fechaRetiro: DateTime(2026, 3, 6),
    fechaVencimiento: DateTime(2026, 3, 17, 18),
    renovado: renovado,
    estado: EstadoPrestamo.activo,
  ),
  ejemplar: _ejemplar(),
  libro: Libro(
    idLibro: 1,
    titulo: 'Libro de prueba',
    isbn: '978-987-0000-01-0',
    autor: 'Autor de prueba',
    edicion: '1.ª edición',
    editorial: 'Editorial de prueba',
    disciplina: 'Pruebas',
    fechaAlta: DateTime(2025),
  ),
  solicitud: conSolicitudPendiente || conSolicitudRechazada
      ? SolicitudRenovacion(
          idSolicitud: 1,
          idPrestamo: 1,
          idSocio: 1,
          fechaSolicitud: DateTime(2026, 3, 9),
          estado: conSolicitudRechazada
              ? EstadoSolicitud.rechazada
              : EstadoSolicitud.pendiente,
        )
      : null,
);
