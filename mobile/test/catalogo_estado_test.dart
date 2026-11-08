import 'dart:async';

import 'package:biblioteca_movil/datos/modelos/libro.dart';
import 'package:biblioteca_movil/datos/modelos/socio.dart';
import 'package:biblioteca_movil/datos/modelos/usuario.dart';
import 'package:biblioteca_movil/datos/proveedores.dart';
import 'package:biblioteca_movil/datos/repositorios/catalogo_repositorio.dart';
import 'package:biblioteca_movil/datos/repositorios/circulacion_repositorio.dart';
import 'package:biblioteca_movil/datos/repositorios/excepciones.dart';
import 'package:biblioteca_movil/datos/repositorios/sesion_repositorio.dart';
import 'package:biblioteca_movil/funcionalidades/acceso/estado/sesion_estado.dart';
import 'package:biblioteca_movil/funcionalidades/catalogo/estado/catalogo_estado.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

/// Paginado del catálogo (enunciado de la Etapa 2, punto 1): cargar por tramos,
/// reiniciar al cambiar los criterios y no mezclar resultados de búsquedas distintas.
void main() {
  late _CatalogoFalso catalogo;
  late _CirculacionFalsa circulacion;

  ProviderContainer contenedor({bool conSesion = false}) {
    final c = ProviderContainer(
      overrides: [
        catalogoRepositorioProvider.overrideWithValue(catalogo),
        circulacionRepositorioProvider.overrideWithValue(circulacion),
        sesionProvider.overrideWith(
          () => _SesionFija(conSesion ? _sesion() : null),
        ),
      ],
    );
    addTearDown(c.dispose);

    // Mantiene vivo el provider entre lecturas.
    c.listen(catalogoProvider, (_, _) {});

    return c;
  }

  setUp(() {
    catalogo = _CatalogoFalso(cantidad: 45);
    circulacion = _CirculacionFalsa();
  });

  test('carga la primera página y después las siguientes', () async {
    final c = contenedor();

    var estado = await c.read(catalogoProvider.future);
    expect(estado.libros, hasLength(20));
    expect(estado.total, 45);
    expect(estado.hayMas, isTrue);

    await c.read(catalogoProvider.notifier).cargarMas();
    await c.read(catalogoProvider.notifier).cargarMas();
    estado = c.read(catalogoProvider).value!;

    expect(estado.libros, hasLength(45));
    expect(estado.libros.map((l) => l.idLibro).toSet(), hasLength(45));
    expect(estado.hayMas, isFalse);
    expect(catalogo.paginasPedidas, [1, 2, 3]);
  });

  test('sin más páginas no vuelve a pedir', () async {
    catalogo = _CatalogoFalso(cantidad: 5);
    final c = contenedor();

    await c.read(catalogoProvider.future);
    await c.read(catalogoProvider.notifier).cargarMas();

    expect(catalogo.paginasPedidas, [1]);
  });

  test('dos pedidos simultáneos de la página siguiente se hacen una sola vez', () async {
    final c = contenedor();
    await c.read(catalogoProvider.future);

    await Future.wait([
      c.read(catalogoProvider.notifier).cargarMas(),
      c.read(catalogoProvider.notifier).cargarMas(),
    ]);

    expect(catalogo.paginasPedidas, [1, 2]);
    expect(c.read(catalogoProvider).value!.libros, hasLength(40));
  });

  test('al cambiar un filtro el paginado vuelve a la primera página', () async {
    final c = contenedor();
    await c.read(catalogoProvider.future);
    await c.read(catalogoProvider.notifier).cargarMas();

    c.read(filtrosProvider.notifier).soloDestacados(true);
    final estado = await c.read(catalogoProvider.future);

    expect(catalogo.ultimosFiltros.soloDestacados, isTrue);
    expect(estado.pagina, 1);
    expect(catalogo.paginasPedidas.last, 1);
  });

  test('al cambiar el orden también vuelve a la primera página', () async {
    final c = contenedor();
    await c.read(catalogoProvider.future);
    await c.read(catalogoProvider.notifier).cargarMas();

    c.read(filtrosProvider.notifier).ordenar(OrdenCatalogo.masRecientes);
    final estado = await c.read(catalogoProvider.future);

    expect(estado.pagina, 1);
    expect(estado.libros, hasLength(20));
    expect(catalogo.ultimosFiltros.orden, OrdenCatalogo.masRecientes);
  });

  test('una página que llega después de cambiar el filtro se descarta', () async {
    final c = contenedor();
    await c.read(catalogoProvider.future);

    // La página 2 de la búsqueda vieja queda demorada.
    final demora = catalogo.demorarProxima = Completer<void>();
    final pedido = c.read(catalogoProvider.notifier).cargarMas();

    c.read(filtrosProvider.notifier).buscar('nuevo');
    await c.read(catalogoProvider.future);

    demora.complete();
    await pedido;

    final estado = c.read(catalogoProvider).value!;
    expect(estado.pagina, 1);
    expect(estado.libros, hasLength(20), reason: 'No se mezclan páginas de dos búsquedas.');
  });

  test('si falla la página siguiente se conservan las ya cargadas', () async {
    final c = contenedor();
    await c.read(catalogoProvider.future);

    catalogo.fallarProxima = true;
    await c.read(catalogoProvider.notifier).cargarMas();

    var estado = c.read(catalogoProvider).value!;
    expect(estado.libros, hasLength(20));
    expect(estado.errorAlCargarMas, isA<SinConexionExcepcion>());

    // Reintentar funciona y limpia el error.
    await c.read(catalogoProvider.notifier).cargarMas();
    estado = c.read(catalogoProvider).value!;
    expect(estado.libros, hasLength(40));
    expect(estado.errorAlCargarMas, isNull);
  });

  test('un visitante no consulta la circulación', () async {
    final c = contenedor();

    final estado = await c.read(catalogoProvider.future);

    expect(estado.circulacion, isEmpty);
    expect(circulacion.consultas, isEmpty);
  });

  test('con sesión se agrega la circulación de cada página', () async {
    final c = contenedor(conSesion: true);

    await c.read(catalogoProvider.future);
    await c.read(catalogoProvider.notifier).cargarMas();
    final estado = c.read(catalogoProvider).value!;

    expect(circulacion.consultas, hasLength(2));
    expect(estado.circulacion.keys, hasLength(40));
  });

  test('si falla la circulación el catálogo se muestra igual', () async {
    circulacion.fallar = true;
    final c = contenedor(conSesion: true);

    final estado = await c.read(catalogoProvider.future);

    expect(estado.libros, hasLength(20));
    expect(estado.circulacion, isEmpty);
  });
}

// --- Dobles de prueba -----------------------------------------------------------

class _CatalogoFalso implements CatalogoRepositorio {
  _CatalogoFalso({required this.cantidad});

  final int cantidad;
  final paginasPedidas = <int>[];
  FiltrosCatalogo ultimosFiltros = const FiltrosCatalogo();
  bool fallarProxima = false;
  Completer<void>? demorarProxima;

  @override
  Future<PaginaLibros> buscar(FiltrosCatalogo filtros, {int pagina = 1}) async {
    paginasPedidas.add(pagina);
    ultimosFiltros = filtros;

    final demora = demorarProxima;
    if (demora != null) {
      demorarProxima = null;
      await demora.future;
    }

    if (fallarProxima) {
      fallarProxima = false;
      throw const SinConexionExcepcion();
    }

    const tamano = CatalogoRepositorio.porPagina;
    final desde = (pagina - 1) * tamano;

    return PaginaLibros(
      libros: [
        for (var id = desde + 1; id <= cantidad && id <= desde + tamano; id++) _libro(id),
      ],
      pagina: pagina,
      ultimaPagina: (cantidad / tamano).ceil(),
      total: cantidad,
      diasNovedad: 30,
    );
  }

  @override
  Future<Libro> obtener(int idLibro) async => _libro(idLibro);

  @override
  Future<List<String>> disciplinas() async => const [];

  @override
  Future<List<String>> editoriales() async => const [];
}

class _CirculacionFalsa implements CirculacionRepositorio {
  final consultas = <List<int>>[];
  bool fallar = false;

  @override
  Future<Circulacion> deLibro(int idLibro) async =>
      Circulacion(idLibro: idLibro, totalEjemplares: 1, ejemplaresDisponibles: 1);

  @override
  Future<Map<int, Circulacion>> deLibros(List<int> ids) async {
    consultas.add(ids);
    if (fallar) throw const ErrorServidorExcepcion();

    return {
      for (final id in ids)
        id: Circulacion(idLibro: id, totalEjemplares: 2, ejemplaresDisponibles: 1),
    };
  }
}

class _SesionFija extends SesionNotifier {
  _SesionFija(this._sesion);

  final Sesion? _sesion;

  @override
  Sesion? build() => _sesion;
}

Libro _libro(int id) => Libro(
  idLibro: id,
  titulo: 'Libro $id',
  isbn: '978-0-00-0000$id',
  autor: 'Autor',
  edicion: '1ra',
  editorial: 'Editorial',
  disciplina: 'Informática',
  fechaAlta: DateTime(2026),
);

Sesion _sesion() => Sesion(
  usuario: Usuario(
    idUsuario: 1,
    nombreUsuario: 'socio',
    rol: RolUsuario.socio,
    idSocio: 1,
    fechaCreacion: DateTime(2026),
  ),
  socio: Socio(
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
    fechaAlta: DateTime(2025),
  ),
);
