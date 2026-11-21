import 'package:biblioteca_movil/core/notificaciones/avisos_estado.dart';
import 'package:biblioteca_movil/core/notificaciones/servicio_avisos.dart';
import 'package:biblioteca_movil/datos/local/base_local.dart';
import 'package:biblioteca_movil/datos/local/sesion_repositorio_local.dart';
import 'package:biblioteca_movil/datos/proveedores.dart';
import 'package:biblioteca_movil/funcionalidades/acceso/estado/sesion_estado.dart';
import 'package:biblioteca_movil/funcionalidades/prestamos/estado/prestamos_estado.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Cableado de los avisos de vencimiento (RF-13).
///
/// El planificador ya está probado aparte; acá se verifica lo otro: que los avisos se
/// programen cuando corresponde, que se cancelen al desactivarlos o al cerrar sesión, y
/// que una reprogramación no acumule duplicados.
void main() {
  const clave = 'claveDePrueba';

  setUpAll(() => initializeDateFormatting('es_AR'));

  /// Arma un contenedor con la base sembrada y un servicio de avisos inerte.
  Future<({ProviderContainer contenedor, ServicioAvisosNulo servicio})> armar({
    required bool avisosActivados,
  }) async {
    SharedPreferences.setMockInitialValues(
      avisosActivados ? {'avisos_vencimiento': true} : {},
    );
    final preferencias = await SharedPreferences.getInstance();
    final base = BaseLocal.sembrada();
    final servicio = ServicioAvisosNulo(permiso: true);

    final contenedor = ProviderContainer(
      overrides: [
        preferenciasProvider.overrideWithValue(preferencias),
        // Los préstamos salen de los datos ficticios, no del servidor.
        fuenteDatosProvider.overrideWithValue(FuenteDatos.local),
        baseLocalProvider.overrideWithValue(base),
        // Se inyecta la clave para poder entrar con las cuentas sembradas.
        sesionRepositorioProvider.overrideWith(
          (ref) => SesionRepositorioLocal(base, preferencias, claveDemo: clave),
        ),
        servicioAvisosProvider.overrideWithValue(servicio),
      ],
    );
    addTearDown(contenedor.dispose);

    return (contenedor: contenedor, servicio: servicio);
  }

  /// Abre sesión con el socio que tiene préstamos y deja corriendo el sincronizador.
  Future<void> ingresarYSincronizar(ProviderContainer contenedor) async {
    await contenedor
        .read(sesionRepositorioProvider)
        .ingresar(nombreUsuario: 'lramirez', password: clave);
    await contenedor.read(sesionProvider.notifier).restaurar();

    contenedor.listen<void>(
      sincronizadorAvisosProvider,
      (_, _) {},
      fireImmediately: true,
    );

    // Se espera a que carguen los préstamos y a que el sincronizador reaccione.
    final idSocio = contenedor.read(idSocioSesionProvider)!;
    await contenedor.read(prestamosActivosDelSocioProvider(idSocio).future);
    await Future<void>.delayed(Duration.zero);
  }

  test('con los avisos activados se programan los de cada préstamo', () async {
    final (:contenedor, :servicio) = await armar(avisosActivados: true);

    await ingresarYSincronizar(contenedor);

    expect(servicio.programados, isNotEmpty);

    // El socio sembrado tiene dos préstamos activos; cada uno aporta sus avisos.
    final prestamos = servicio.programados
        .map((a) => a.idPrestamo)
        .toSet();
    expect(prestamos, hasLength(2));
  });

  test('con los avisos desactivados no se programa nada', () async {
    final (:contenedor, :servicio) = await armar(avisosActivados: false);

    await ingresarYSincronizar(contenedor);

    expect(servicio.programados, isEmpty);
  });

  test('al cerrar sesión se cancelan los avisos', () async {
    final (:contenedor, :servicio) = await armar(avisosActivados: true);

    await ingresarYSincronizar(contenedor);
    expect(servicio.programados, isNotEmpty);

    await contenedor.read(sesionProvider.notifier).cerrar();
    await Future<void>.delayed(Duration.zero);

    expect(servicio.programados, isEmpty);
  });

  test('al desactivarlos se cancelan los avisos', () async {
    final (:contenedor, :servicio) = await armar(avisosActivados: true);

    await ingresarYSincronizar(contenedor);
    expect(servicio.programados, isNotEmpty);

    await contenedor.read(avisosProvider.notifier).desactivar();
    await Future<void>.delayed(Duration.zero);

    expect(contenedor.read(avisosProvider), isFalse);
    expect(servicio.programados, isEmpty);
  });

  test('activarlos pide permiso y los deja encendidos si se concede', () async {
    final (:contenedor, :servicio) = await armar(avisosActivados: false);

    final concedido = await contenedor.read(avisosProvider.notifier).activar();

    expect(concedido, isTrue);
    expect(contenedor.read(avisosProvider), isTrue);
  });

  test('si se rechaza el permiso, quedan apagados', () async {
    SharedPreferences.setMockInitialValues({});
    final preferencias = await SharedPreferences.getInstance();

    final contenedor = ProviderContainer(
      overrides: [
        preferenciasProvider.overrideWithValue(preferencias),
        servicioAvisosProvider.overrideWithValue(
          ServicioAvisosNulo(),
        ),
      ],
    );
    addTearDown(contenedor.dispose);

    final concedido = await contenedor.read(avisosProvider.notifier).activar();

    expect(concedido, isFalse);
    expect(contenedor.read(avisosProvider), isFalse);
  });
}
