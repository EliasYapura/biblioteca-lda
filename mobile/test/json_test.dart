import 'package:biblioteca_movil/datos/modelos/json.dart';
import 'package:flutter_test/flutter_test.dart';

/// Fechas de la API en hora de la biblioteca, independientes de la zona del teléfono.
///
/// Las pruebas no dependen de la zona de la máquina que las corre: el resultado es una
/// fecha sin zona con la hora del reloj tal como la mandó el servidor.
void main() {
  test('conserva la hora del servidor y descarta el desfase', () {
    expect(fechaDesdeJson('2026-11-17T18:00:00-03:00'), DateTime(2026, 11, 17, 18));
  });

  test('el resultado no depende de la zona del teléfono', () {
    final fecha = fechaDesdeJson('2026-11-17T18:00:00-03:00')!;

    // Una fecha sin zona: su hora es 18 en cualquier dispositivo. Convertida a la
    // zona de un teléfono en UTC habría sido 21.
    expect(fecha.isUtc, isFalse);
    expect(fecha.hour, 18);
  });

  test('admite el desfase en sus distintas formas', () {
    expect(fechaDesdeJson('2026-11-17T18:00:00+00:00'), DateTime(2026, 11, 17, 18));
    expect(fechaDesdeJson('2026-11-17T18:00:00Z'), DateTime(2026, 11, 17, 18));
    expect(fechaDesdeJson('2026-11-17T18:00:00-0300'), DateTime(2026, 11, 17, 18));
  });

  test('una fecha sin hora es ese día del calendario', () {
    expect(fechaDesdeJson('2026-11-10'), DateTime(2026, 11, 10));
  });

  test('sin fecha devuelve null', () {
    expect(fechaDesdeJson(null), isNull);
    expect(fechaDesdeJson(12), isNull);
  });
}
