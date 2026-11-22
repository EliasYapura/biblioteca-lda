import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// Los textos de la aplicación están escritos en forma **neutra**, igual que el sistema
/// web: "Registrarse", "Buscar por título", "La sesión venció", como "Cerrar sesión".
///
/// Recorre el código de `lib/` —sin los comentarios— buscando formas que le hablan
/// directamente al usuario: el voseo, el tuteo y las formas de usted más comunes en
/// botones, indicaciones y avisos. Así un texto nuevo no rompe la convención sin que
/// nadie lo note.
void main() {
  // Formas que no aparecen en un texto neutro. Se buscan como palabras sueltas.
  const prohibidas = [
    // Voseo y tuteo.
    'tu', 'tus', 'te', 'vos', 'sos', 'seas', 'tuyo', 'tuya', 'vas',
    'tenés', 'podés', 'querés', 'necesitás', 'buscás', 'recordás', 'retirás',
    'ingresá', 'buscá', 'intentá', 'revisá', 'esperá', 'consultá', 'probá', 'quitá',
    'reservá', 'volvé', 'devolvé', 'pasá', 'tocá', 'elegí', 'registrate', 'acercate',
    'retiralo', 'devolvelo', 'devolvelos', 'renovalo', 'recuperala',
    'pediste', 'acumulaste', 'alcanzaste', 'devolviste', 'registraste', 'dejaste',
    'hiciste', 'debías',
    // Usted: posesivos e indicaciones dirigidas al usuario.
    'su', 'sus', 'suya', 'usted', 'le',
    'ingrese', 'regístrese', 'busque', 'elija', 'escriba', 'repita', 'revise',
    'consulte', 'intente', 'espere', 'vuelva', 'acérquese', 'devuelva', 'devuélvalo',
    'pida', 'reserve', 'indique', 'use', 'pase', 'pruebe', 'quite', 'recupérela',
    'retírelo', 'ejecute', 'seleccione', 'complete',
    // Pretéritos que tienen al usuario de sujeto. "Se pidió" o "se alcanzó" son
    // impersonales y valen; por eso no están.
    'acumuló', 'devolvió', 'registró', 'dejó',
    'pudimos', 'verifiquemos', 'avisamos',
  ];

  final patron = RegExp(
    '(?<![\\wáéíóúñ])(${prohibidas.join('|')})(?![\\wáéíóúñ])',
    caseSensitive: false,
    unicode: true,
  );

  test('ningún texto de la aplicación le habla al usuario de vos, de tú ni de usted', () {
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

    expect(hallazgos, isEmpty, reason: 'Textos que no son neutros:\n${hallazgos.join('\n')}');
  });

  test('la búsqueda detecta el voseo, el tuteo y el trato de usted', () {
    // Control de la propia prueba: si el patrón dejara de funcionar, la anterior
    // pasaría siempre.
    expect(patron.hasMatch("'Tenés 1 préstamo vencido'"), isTrue);
    expect(patron.hasMatch("'Ingresá para reservar'"), isTrue);
    expect(patron.hasMatch("'Libros en tu poder'"), isTrue);
    expect(patron.hasMatch("'Debías retirarlo ayer'"), isTrue);
    expect(patron.hasMatch("'Regístrese'"), isTrue);
    expect(patron.hasMatch("'Ingrese para reservar'"), isTrue);
    expect(patron.hasMatch("'Libros en su poder'"), isTrue);
    expect(patron.hasMatch("'No pudimos cargar el libro'"), isTrue);

    expect(patron.hasMatch("'Registrarse'"), isFalse);
    expect(patron.hasMatch("'Ingresar para reservar'"), isFalse);
    expect(patron.hasMatch("'Buscar un libro en el catálogo y reservar un ejemplar.'"), isFalse);
    expect(patron.hasMatch("'Cerrar sesión'"), isFalse);
  });
}
