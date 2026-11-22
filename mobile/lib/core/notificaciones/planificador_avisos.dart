import '../../datos/modelos/prestamo.dart';
import '../formato/fechas.dart';
import '../reglas/dias_habiles.dart';
import 'aviso_vencimiento.dart';

/// Decide qué avisos de vencimiento corresponden a los préstamos activos (RF-13).
///
/// Está separado del envío de notificaciones a propósito: acá vive la regla —cuántos
/// avisos, cuándo y con qué texto— y se puede probar sin dispositivo ni complementos.
class PlanificadorAvisos {
  const PlanificadorAvisos._();

  /// Días de anticipación del primer aviso.
  static const int diasDeAnticipacion = 2;

  /// Hora del día en que se muestran los avisos. A las 9 de la mañana el socio
  /// todavía llega a pasar por la biblioteca.
  static const int horaDelAviso = 9;

  /// Avisos a programar para los préstamos activos.
  ///
  /// Por cada préstamo sin devolver se arman dos: uno [diasDeAnticipacion] días antes
  /// del vencimiento y otro el mismo día. Se descartan los que caen en el pasado, de
  /// modo que un préstamo que vence hoy o mañana genere sólo los que todavía sirven.
  static List<AvisoVencimiento> planificar(
    List<PrestamoDetallado> activos, [
    DateTime? ahora,
  ]) {
    final momento = ahora ?? DateTime.now();
    final avisos = <AvisoVencimiento>[];

    for (final item in activos) {
      final prestamo = item.prestamo;
      if (!prestamo.estaActivo) continue;

      final vencimiento = prestamo.fechaVencimiento;

      final previo = _aLaHoraDelAviso(
        vencimiento,
        restandoDias: diasDeAnticipacion,
      );
      if (previo.isAfter(momento)) {
        avisos.add(
          AvisoVencimiento(
            id: _idDe(prestamo.idPrestamo, 0),
            idPrestamo: prestamo.idPrestamo,
            momento: previo,
            titulo: 'Un préstamo vence pronto',
            cuerpo:
                '${item.libro.titulo} vence el '
                '${Fechas.corta(vencimiento)}. La renovación se puede pedir '
                'desde la aplicación, si todavía no se pidió.',
          ),
        );
      }

      final elDia = _aLaHoraDelAviso(vencimiento);
      if (elDia.isAfter(momento)) {
        avisos.add(
          AvisoVencimiento(
            id: _idDe(prestamo.idPrestamo, 1),
            idPrestamo: prestamo.idPrestamo,
            momento: elDia,
            titulo: 'Un préstamo vence hoy',
            cuerpo:
                '${item.libro.titulo} vence hoy a las '
                '${DiasHabiles.horaCierre}:00. Para evitar una sanción, hay que '
                'devolverlo o pedir la renovación.',
          ),
        );
      }
    }

    avisos.sort((a, b) => a.momento.compareTo(b.momento));

    return avisos;
  }

  static DateTime _aLaHoraDelAviso(
    DateTime vencimiento, {
    int restandoDias = 0,
  }) => DateTime(
    vencimiento.year,
    vencimiento.month,
    vencimiento.day - restandoDias,
    horaDelAviso,
  );

  /// Dos avisos por préstamo, con identificadores estables y sin colisiones.
  static int _idDe(int idPrestamo, int variante) => idPrestamo * 10 + variante;
}
