/// Demora artificial de las implementaciones locales.
///
/// Los datos de la Etapa 2 están en memoria y responden al instante, con lo cual los
/// estados de carga de la interfaz nunca se verían. Esta demora los hace visibles y
/// obliga a que las pantallas estén escritas para datos asincrónicos, que es lo que van
/// a recibir cuando en la Etapa 3 los traiga la API.
class DemoraSimulada {
  const DemoraSimulada._();

  /// Consultas de lectura.
  static Future<void> breve() =>
      Future<void>.delayed(const Duration(milliseconds: 350));

  /// Operaciones de escritura, que en la API tendrán ida y vuelta.
  static Future<void> escritura() =>
      Future<void>.delayed(const Duration(milliseconds: 550));
}
