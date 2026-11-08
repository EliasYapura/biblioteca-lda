import 'package:biblioteca_movil/core/reglas/reglas_biblioteca.dart';
import 'package:biblioteca_movil/datos/modelos/ejemplar.dart';
import 'package:biblioteca_movil/datos/modelos/libro.dart';
import 'package:biblioteca_movil/datos/modelos/prestamo.dart';
import 'package:biblioteca_movil/datos/modelos/reserva.dart';
import 'package:biblioteca_movil/datos/modelos/socio.dart';
import 'package:flutter_test/flutter_test.dart';

/// Las reglas que la aplicación replica del backend para habilitar o deshabilitar
/// acciones. Si divergen de las del servidor, el socio recibe errores que no esperaba.
void main() {
  final ahora = DateTime(2026, 1, 14, 10);

  group('límite de préstamos simultáneos', () {
    test('con 3 préstamos activos no puede pedir otro', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        socio: _socio(),
        ejemplar: _ejemplar(idEjemplar: 99),
        prestamosDelSocio: [
          _prestamo(idPrestamo: 1, idEjemplar: 1, ahora: ahora),
          _prestamo(idPrestamo: 2, idEjemplar: 2, ahora: ahora),
          _prestamo(idPrestamo: 3, idEjemplar: 3, ahora: ahora),
        ],
        momento: ahora,
      );

      expect(motivos, contains(contains('3 libros prestados')));
    });

    test('con 2 préstamos activos sí puede pedir otro', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        socio: _socio(),
        ejemplar: _ejemplar(idEjemplar: 99),
        prestamosDelSocio: [
          _prestamo(idPrestamo: 1, idEjemplar: 1, ahora: ahora),
          _prestamo(idPrestamo: 2, idEjemplar: 2, ahora: ahora),
        ],
        momento: ahora,
      );

      expect(motivos, isEmpty);
    });

    test('los préstamos devueltos no ocupan cupo', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        socio: _socio(),
        ejemplar: _ejemplar(idEjemplar: 99),
        prestamosDelSocio: [
          for (var i = 1; i <= 5; i++)
            _prestamo(
              idPrestamo: i,
              idEjemplar: i,
              ahora: ahora,
              devuelto: true,
            ),
        ],
        momento: ahora,
      );

      expect(motivos, isEmpty);
    });

    test('un socio sancionado no puede pedir prestado', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        socio: _socio(sancionado: true),
        ejemplar: _ejemplar(idEjemplar: 99),
        prestamosDelSocio: const [],
        momento: ahora,
      );

      expect(motivos, contains(contains('sancionado')));
    });

    test('no puede pedir un ejemplar que ya tiene prestado', () {
      final motivos = ReglasBiblioteca.motivosNoPuedePrestar(
        socio: _socio(),
        ejemplar: _ejemplar(idEjemplar: 7),
        prestamosDelSocio: [
          _prestamo(idPrestamo: 1, idEjemplar: 7, ahora: ahora),
        ],
        momento: ahora,
      );

      expect(motivos, contains(contains('este ejemplar prestado')));
    });
  });

  group('renovación', () {
    test('un préstamo en término y sin renovar se puede renovar', () {
      final prestamo = _prestamo(
        idPrestamo: 1,
        idEjemplar: 1,
        ahora: ahora,
      );

      final motivo = ReglasBiblioteca.motivoNoRenovable(
        prestamo: prestamo,
        socio: _socio(),
        prestamosDelSocio: [prestamo],
        momento: ahora,
      );

      expect(motivo, isNull);
    });

    test('un préstamo ya renovado no se puede renovar otra vez', () {
      final prestamo = _prestamo(
        idPrestamo: 1,
        idEjemplar: 1,
        ahora: ahora,
        renovado: true,
      );

      final motivo = ReglasBiblioteca.motivoNoRenovable(
        prestamo: prestamo,
        socio: _socio(),
        prestamosDelSocio: [prestamo],
        momento: ahora,
      );

      expect(motivo, contains('ya fue renovado'));
    });

    test('un préstamo vencido no se puede renovar', () {
      final prestamo = _prestamo(
        idPrestamo: 1,
        idEjemplar: 1,
        ahora: ahora,
        vencidoHaceDias: 3,
      );

      final motivo = ReglasBiblioteca.motivoNoRenovable(
        prestamo: prestamo,
        socio: _socio(),
        prestamosDelSocio: [prestamo],
        momento: ahora,
      );

      expect(motivo, contains('vencido'));
    });

    test('tener otro préstamo vencido impide renovar', () {
      final enTermino = _prestamo(
        idPrestamo: 1,
        idEjemplar: 1,
        ahora: ahora,
      );
      final vencido = _prestamo(
        idPrestamo: 2,
        idEjemplar: 2,
        ahora: ahora,
        vencidoHaceDias: 5,
      );

      final motivo = ReglasBiblioteca.motivoNoRenovable(
        prestamo: enTermino,
        socio: _socio(),
        prestamosDelSocio: [enTermino, vencido],
        momento: ahora,
      );

      expect(motivo, contains('otros préstamos vencidos'));
    });
  });

  group('reservas', () {
    test('no puede reservar dos ejemplares del mismo libro', () {
      final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
        socio: _socio(),
        ejemplar: _ejemplar(idEjemplar: 20, idLibro: 4),
        idLibro: 4,
        prestamosDelSocio: const [],
        reservasDelSocio: [_reservaDetallada(idEjemplar: 21, idLibro: 4)],
        momento: ahora,
      );

      expect(motivos, contains(contains('reserva pendiente de este libro')));
    });

    test('puede reservar un libro distinto al que ya tiene reservado', () {
      final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
        socio: _socio(),
        ejemplar: _ejemplar(idEjemplar: 20, idLibro: 9),
        idLibro: 9,
        prestamosDelSocio: const [],
        reservasDelSocio: [_reservaDetallada(idEjemplar: 21, idLibro: 4)],
        momento: ahora,
      );

      expect(motivos, isEmpty);
    });

    test(
      'dos préstamos activos más una reserva pendiente agotan el cupo',
      () {
        final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
          socio: _socio(),
          ejemplar: _ejemplar(idEjemplar: 20, idLibro: 9),
          idLibro: 9,
          prestamosDelSocio: [
            _prestamo(idPrestamo: 1, idEjemplar: 1, ahora: ahora),
            _prestamo(idPrestamo: 2, idEjemplar: 2, ahora: ahora),
          ],
          reservasDelSocio: [_reservaDetallada(idEjemplar: 21, idLibro: 4)],
          momento: ahora,
        );

        expect(motivos, contains(contains('superaría el límite')));
      },
    );

    test('un socio sancionado no puede reservar', () {
      final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
        socio: _socio(sancionado: true),
        ejemplar: _ejemplar(idEjemplar: 20, idLibro: 9),
        idLibro: 9,
        prestamosDelSocio: const [],
        reservasDelSocio: const [],
        momento: ahora,
      );

      expect(motivos, contains(contains('sancionado')));
    });

    test('no se puede reservar un ejemplar que no está disponible', () {
      final motivos = ReglasBiblioteca.motivosNoPuedeReservar(
        socio: _socio(),
        ejemplar: _ejemplar(
          idEjemplar: 20,
          idLibro: 9,
          estado: EstadoEjemplar.prestado,
        ),
        idLibro: 9,
        prestamosDelSocio: const [],
        reservasDelSocio: const [],
        momento: ahora,
      );

      expect(motivos, contains(contains('no está disponible')));
    });
  });

  group('cancelación de reservas', () {
    test('una reserva pendiente se puede cancelar', () {
      expect(
        ReglasBiblioteca.motivoNoCancelable(_reserva()),
        isNull,
      );
    });

    test('una reserva ya cancelada no se puede volver a cancelar', () {
      expect(
        ReglasBiblioteca.motivoNoCancelable(
          _reserva(estado: EstadoReserva.cancelada),
        ),
        contains('ya está cancelada'),
      );
    });

    test('una reserva ya retirada no se puede cancelar', () {
      expect(
        ReglasBiblioteca.motivoNoCancelable(
          _reserva(estado: EstadoReserva.ejecutada),
        ),
        contains('ya fue retirada'),
      );
    });
  });

  group('plazo de retiro de la reserva', () {
    test('se cuenta contra la fecha de retiro comprometida', () {
      final reserva = _reserva(
        fechaInicio: DateTime(2026, 1, 16),
        fechaFin: DateTime(2026, 1, 27),
      );

      expect(reserva.diasParaRetirar(DateTime(2026, 1, 14)), 2);
    });

    test('es negativo y marca el plazo vencido si la fecha ya pasó', () {
      final reserva = _reserva(
        fechaInicio: DateTime(2026, 1, 12),
        fechaFin: DateTime(2026, 1, 23),
      );

      expect(reserva.diasParaRetirar(DateTime(2026, 1, 14)), -2);
      expect(reserva.plazoVencido(DateTime(2026, 1, 14)), isTrue);
    });
  });
}

// --- Datos de prueba ------------------------------------------------------------

Socio _socio({bool sancionado = false, bool activo = true}) => Socio(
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
  activo: activo,
  sancionado: sancionado,
  fechaAlta: DateTime(2025, 1, 1),
);

Ejemplar _ejemplar({
  required int idEjemplar,
  int idLibro = 1,
  EstadoEjemplar estado = EstadoEjemplar.disponible,
}) => Ejemplar(
  idEjemplar: idEjemplar,
  idLibro: idLibro,
  codigoEjemplar: 'TST-${idEjemplar.toString().padLeft(3, '0')}',
  estado: estado,
  fechaAlta: DateTime(2025, 1, 1),
);

Prestamo _prestamo({
  required int idPrestamo,
  required int idEjemplar,
  required DateTime ahora,
  bool renovado = false,
  bool devuelto = false,
  int? vencidoHaceDias,
}) {
  final vencimiento = vencidoHaceDias == null
      ? ahora.add(const Duration(days: 5))
      : ahora.subtract(Duration(days: vencidoHaceDias));

  return Prestamo(
    idPrestamo: idPrestamo,
    idSocio: 1,
    idEjemplar: idEjemplar,
    tipo: TipoPrestamo.normal,
    fechaRetiro: ahora.subtract(const Duration(days: 2)),
    fechaVencimiento: vencimiento,
    fechaDevolucion: devuelto ? ahora : null,
    renovado: renovado,
    estado: devuelto ? EstadoPrestamo.devuelto : EstadoPrestamo.activo,
  );
}

Reserva _reserva({
  EstadoReserva estado = EstadoReserva.pendiente,
  int idEjemplar = 1,
  DateTime? fechaInicio,
  DateTime? fechaFin,
}) => Reserva(
  idReserva: 1,
  idSocio: 1,
  idEjemplar: idEjemplar,
  fechaInicio: fechaInicio ?? DateTime(2026, 1, 16),
  fechaFin: fechaFin ?? DateTime(2026, 1, 27),
  estado: estado,
  fechaCreacion: DateTime(2026, 1, 13),
);

ReservaDetallada _reservaDetallada({
  required int idEjemplar,
  required int idLibro,
}) => ReservaDetallada(
  reserva: _reserva(idEjemplar: idEjemplar),
  ejemplar: _ejemplar(idEjemplar: idEjemplar, idLibro: idLibro),
  libro: Libro(
    idLibro: idLibro,
    titulo: 'Libro de prueba $idLibro',
    isbn: '978-987-0000-0$idLibro-0',
    autor: 'Autor de prueba',
    edicion: '1.ª edición',
    editorial: 'Editorial de prueba',
    disciplina: 'Pruebas',
    fechaAlta: DateTime(2025, 1, 1),
  ),
);
