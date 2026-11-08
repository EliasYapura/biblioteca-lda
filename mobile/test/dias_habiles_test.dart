import 'package:biblioteca_movil/core/reglas/dias_habiles.dart';
import 'package:flutter_test/flutter_test.dart';

/// El cálculo de días hábiles es la regla más delicada que la aplicación replica del
/// backend: si no coincide, la fecha que ve el socio no es la que guarda el servidor.
void main() {
  group('calcularFechaVencimiento', () {
    test('suma 7 días hábiles sin contar el día de retiro', () {
      // Lunes 5 de enero de 2026.
      final retiro = DateTime(2026, 1, 5, 10, 30);

      final vencimiento = DiasHabiles.calcularFechaVencimiento(retiro);

      // Martes a viernes (4), se saltea el fin de semana, lunes a miércoles (3).
      expect(vencimiento, DateTime(2026, 1, 14, 18));
    });

    test('vence siempre a las 18:00, la hora de cierre', () {
      final vencimiento = DiasHabiles.calcularFechaVencimiento(
        DateTime(2026, 3, 11, 9, 5),
      );

      expect(vencimiento.hour, DiasHabiles.horaCierre);
      expect(vencimiento.minute, 0);
    });

    test('un retiro el viernes no cuenta el fin de semana', () {
      // Viernes 9 de enero de 2026.
      final vencimiento = DiasHabiles.calcularFechaVencimiento(
        DateTime(2026, 1, 9),
      );

      // Lunes a viernes (5) más lunes y martes (2).
      expect(vencimiento, DateTime(2026, 1, 20, 18));
    });

    test('nunca cae en sábado ni en domingo', () {
      for (var dia = 1; dia <= 28; dia++) {
        final vencimiento = DiasHabiles.calcularFechaVencimiento(
          DateTime(2026, 4, dia),
        );

        expect(DiasHabiles.esDiaHabil(vencimiento), isTrue);
      }
    });
  });

  group('esDiaHabil', () {
    test('de lunes a viernes es hábil', () {
      // Lunes 5 a viernes 9 de enero de 2026.
      for (var dia = 5; dia <= 9; dia++) {
        expect(DiasHabiles.esDiaHabil(DateTime(2026, 1, dia)), isTrue);
      }
    });

    test('sábado y domingo no son hábiles', () {
      expect(DiasHabiles.esDiaHabil(DateTime(2026, 1, 10)), isFalse);
      expect(DiasHabiles.esDiaHabil(DateTime(2026, 1, 11)), isFalse);
    });
  });

  group('estaVencido y diasRetraso', () {
    final vencimiento = DateTime(2026, 1, 14, 18);

    test('no está vencido antes de la hora de cierre', () {
      expect(
        DiasHabiles.estaVencido(vencimiento, DateTime(2026, 1, 14, 17, 59)),
        isFalse,
      );
    });

    test('está vencido después de la hora de cierre', () {
      expect(
        DiasHabiles.estaVencido(vencimiento, DateTime(2026, 1, 14, 18, 1)),
        isTrue,
      );
    });

    test('sin retraso devuelve 0', () {
      expect(
        DiasHabiles.diasRetraso(vencimiento, DateTime(2026, 1, 14, 10)),
        0,
      );
    });

    test('cuenta los días corridos de retraso, no los hábiles', () {
      // Del miércoles 14 al lunes 19 hay 5 días corridos.
      expect(
        DiasHabiles.diasRetraso(vencimiento, DateTime(2026, 1, 19, 10)),
        5,
      );
    });
  });

  group('diasHastaVencimiento', () {
    test('cuenta los días que faltan', () {
      expect(
        DiasHabiles.diasHastaVencimiento(
          DateTime(2026, 1, 14, 18),
          DateTime(2026, 1, 11, 9),
        ),
        3,
      );
    });

    test('es negativo si ya venció', () {
      expect(
        DiasHabiles.diasHastaVencimiento(
          DateTime(2026, 1, 14, 18),
          DateTime(2026, 1, 16, 9),
        ),
        -2,
      );
    });
  });
}
