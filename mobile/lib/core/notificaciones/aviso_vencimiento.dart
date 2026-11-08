/// Un aviso de vencimiento ya resuelto: qué decir y cuándo mostrarlo.
///
/// Es un dato plano, sin dependencia del complemento de notificaciones, para que la
/// decisión de qué avisos corresponden se pueda probar sin un dispositivo.
class AvisoVencimiento {
  const AvisoVencimiento({
    required this.id,
    required this.idPrestamo,
    required this.momento,
    required this.titulo,
    required this.cuerpo,
  });

  /// Identificador estable del aviso en el sistema de notificaciones.
  ///
  /// Se deriva del préstamo, así que reprogramar reemplaza el aviso anterior en lugar
  /// de acumular duplicados.
  final int id;

  final int idPrestamo;
  final DateTime momento;
  final String titulo;
  final String cuerpo;

  @override
  String toString() => 'AvisoVencimiento($id, $momento, $titulo)';
}
