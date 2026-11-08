import 'package:biblioteca_movil/core/notificaciones/planificador_avisos.dart';
import 'package:biblioteca_movil/datos/modelos/ejemplar.dart';
import 'package:biblioteca_movil/datos/modelos/libro.dart';
import 'package:biblioteca_movil/datos/modelos/prestamo.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';

/// Reglas de los avisos de vencimiento (RF-13).
///
/// Se prueban acá, separadas del envío al dispositivo, que es lo que permite
/// verificarlas sin un teléfono ni permisos de notificación.
void main() {
  // Los textos de los avisos llevan fechas formateadas en es_AR.
  setUpAll(() => initializeDateFormatting('es_AR'));

  final ahora = DateTime(2026, 1, 10, 8);

  test('programa dos avisos por préstamo: anticipado y del día', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 20, 18)),
    ], ahora);

    expect(avisos, hasLength(2));
    expect(avisos.first.momento, DateTime(2026, 1, 18, 9));
    expect(avisos.last.momento, DateTime(2026, 1, 20, 9));
  });

  test('los avisos se muestran a la mañana, no a la hora de cierre', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 20, 18)),
    ], ahora);

    for (final aviso in avisos) {
      expect(aviso.momento.hour, PlanificadorAvisos.horaDelAviso);
    }
  });

  test('descarta el aviso anticipado si su fecha ya pasó', () {
    // Vence pasado mañana: el aviso de dos días antes caería hoy a las 9, y ya son
    // las 8... pero el de dos días antes es hoy 9:00, que todavía no pasó.
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 12, 18)),
    ], ahora);

    expect(avisos, hasLength(2));

    // Con el mismo vencimiento pero ya pasadas las 9, el anticipado desaparece.
    final masTarde = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 12, 18)),
    ], DateTime(2026, 1, 10, 10));

    expect(masTarde, hasLength(1));
    expect(masTarde.single.momento, DateTime(2026, 1, 12, 9));
  });

  test('un préstamo que vence hoy a la tarde todavía genera su aviso', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 10, 18)),
    ], DateTime(2026, 1, 10, 8));

    expect(avisos, hasLength(1));
    expect(avisos.single.titulo, contains('vence hoy'));
  });

  test('un préstamo vencido no genera ningún aviso', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 5, 18)),
    ], ahora);

    expect(avisos, isEmpty);
  });

  test('los préstamos devueltos se ignoran', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(
        idPrestamo: 1,
        vence: DateTime(2026, 1, 20, 18),
        devuelto: true,
      ),
    ], ahora);

    expect(avisos, isEmpty);
  });

  test('los identificadores no se repiten entre préstamos ni variantes', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 20, 18)),
      _prestamo(idPrestamo: 2, vence: DateTime(2026, 1, 22, 18)),
      _prestamo(idPrestamo: 3, vence: DateTime(2026, 1, 24, 18)),
    ], ahora);

    expect(avisos, hasLength(6));
    expect(avisos.map((a) => a.id).toSet(), hasLength(6));
  });

  test('el mismo préstamo da siempre los mismos identificadores', () {
    List<int> idsDe(DateTime momento) => PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 7, vence: DateTime(2026, 1, 20, 18)),
    ], momento).map((a) => a.id).toList();

    // Reprogramar no debe duplicar avisos: los ids tienen que coincidir.
    expect(idsDe(ahora), idsDe(DateTime(2026, 1, 11, 8)));
  });

  test('los avisos salen ordenados del más próximo al más lejano', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 25, 18)),
      _prestamo(idPrestamo: 2, vence: DateTime(2026, 1, 15, 18)),
    ], ahora);

    for (var i = 1; i < avisos.length; i++) {
      expect(
        avisos[i - 1].momento.isAfter(avisos[i].momento),
        isFalse,
        reason: 'El aviso $i quedó antes que el anterior.',
      );
    }
  });

  test('el texto nombra el libro y la fecha de vencimiento', () {
    final avisos = PlanificadorAvisos.planificar([
      _prestamo(idPrestamo: 1, vence: DateTime(2026, 1, 20, 18)),
    ], ahora);

    expect(avisos.first.cuerpo, contains('Libro de prueba'));
    expect(avisos.first.cuerpo, contains('20/01/2026'));
  });
}

PrestamoDetallado _prestamo({
  required int idPrestamo,
  required DateTime vence,
  bool devuelto = false,
}) => PrestamoDetallado(
  prestamo: Prestamo(
    idPrestamo: idPrestamo,
    idSocio: 1,
    idEjemplar: idPrestamo,
    tipo: TipoPrestamo.normal,
    fechaRetiro: vence.subtract(const Duration(days: 10)),
    fechaVencimiento: vence,
    fechaDevolucion: devuelto ? vence.subtract(const Duration(days: 1)) : null,
    estado: devuelto ? EstadoPrestamo.devuelto : EstadoPrestamo.activo,
  ),
  ejemplar: Ejemplar(
    idEjemplar: idPrestamo,
    idLibro: idPrestamo,
    codigoEjemplar: 'TST-00$idPrestamo',
    estado: EstadoEjemplar.prestado,
    fechaAlta: DateTime(2025),
  ),
  libro: Libro(
    idLibro: idPrestamo,
    titulo: 'Libro de prueba $idPrestamo',
    isbn: '978-987-0000-0$idPrestamo-0',
    autor: 'Autor de prueba',
    edicion: '1.ª edición',
    editorial: 'Editorial de prueba',
    disciplina: 'Pruebas',
    fechaAlta: DateTime(2025),
  ),
);
