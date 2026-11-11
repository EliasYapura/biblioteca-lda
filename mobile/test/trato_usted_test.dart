import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// La aplicación trata al socio de **usted**, igual que el sistema web.
///
/// Recorre el código de `lib/` —sin los comentarios— buscando formas del voseo o del
/// tuteo, para que un texto nuevo no rompa la convención sin que nadie lo note.
void main() {
  // Formas que no aparecen en el trato de usted. Se buscan como palabras sueltas.
  const prohibidas = [
    'tu', 'tus', 'te', 'vos', 'sos', 'seas', 'tuyo', 'tuya', 'vas',
    'tenés', 'podés', 'querés', 'necesitás', 'buscás', 'recordás', 'retirás',
    'ingresá', 'buscá', 'intentá', 'revisá', 'esperá', 'consultá', 'probá', 'quitá',
    'reservá', 'volvé', 'devolvé', 'pasá', 'tocá', 'elegí', 'registrate', 'acercate',
    'retiralo', 'devolvelo', 'devolvelos', 'renovalo', 'recuperala',
    'pediste', 'acumulaste', 'alcanzaste', 'devolviste', 'registraste', 'dejaste',
    'hiciste',
  ];

  final patron = RegExp(
    '(?<![\\wáéíóúñ])(${prohibidas.join('|')})(?![\\wáéíóúñ])',
    caseSensitive: false,
    unicode: true,
  );

  test('ningún texto de la aplicación usa el voseo ni el tuteo', () {
    final hallazgos = <String>[];

    final archivos = Directory('lib')
        .listSync(recursive: true)
        .whereType<File>()
        .where((f) => f.path.endsWith('.dart'));

    for (final archivo in archivos) {
      final lineas = archivo.readAsLinesSync();
      for (var i = 0; i < lineas.length; i++) {
        final linea = lineas[i].trimLeft();
        if (linea.startsWith('//')) continue;

        // Sólo lo que está entre comillas: los nombres del código no son texto.
        for (final cadena in RegExp(r"'([^'\\]|\\.)*'").allMatches(linea)) {
          final encontrada = patron.firstMatch(cadena.group(0)!);
          if (encontrada != null) {
            hallazgos.add('${archivo.path}:${i + 1}: "${encontrada.group(0)}"');
          }
        }
      }
    }

    expect(hallazgos, isEmpty, reason: 'Textos que no tratan de usted:\n${hallazgos.join('\n')}');
  });

  test('la búsqueda detecta el voseo', () {
    // Control de la propia prueba: si el patrón dejara de funcionar, la anterior
    // pasaría siempre.
    expect(patron.hasMatch("'Tenés 1 préstamo vencido'"), isTrue);
    expect(patron.hasMatch("'Ingresá para reservar'"), isTrue);
    expect(patron.hasMatch("'Libros en tu poder'"), isTrue);
    expect(patron.hasMatch("'Tiene 1 préstamo vencido'"), isFalse);
    expect(patron.hasMatch("'Ingrese para reservar'"), isFalse);
  });
}
