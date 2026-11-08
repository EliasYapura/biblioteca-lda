import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_timezone/flutter_timezone.dart';
import 'package:timezone/data/latest_all.dart' as datos_zonas;
import 'package:timezone/timezone.dart' as tz;

import 'aviso_vencimiento.dart';

/// Contrato del envío de avisos al dispositivo.
///
/// Está detrás de una interfaz para que el resto de la aplicación no dependa del
/// complemento de notificaciones, y para poder sustituirlo por una implementación
/// inerte en las pruebas.
abstract interface class ServicioAvisos {
  /// Prepara el sistema de notificaciones. Hay que llamarlo una vez al arrancar.
  Future<void> inicializar();

  /// Pide el permiso de notificaciones. Devuelve `false` si el socio lo rechaza.
  Future<bool> pedirPermiso();

  /// `true` si el dispositivo tiene habilitadas las notificaciones de la aplicación.
  Future<bool> estanHabilitados();

  /// Reemplaza todos los avisos programados por los indicados.
  Future<void> reprogramar(List<AvisoVencimiento> avisos);

  /// Cancela todos los avisos. Se usa al cerrar sesión.
  Future<void> cancelarTodo();
}

/// Implementación sobre `flutter_local_notifications`.
///
/// Los avisos son **locales**: los programa el propio teléfono a partir de las fechas
/// de vencimiento que la aplicación ya conoce. No hay servidor involucrado, que es lo
/// que permite incluirlos en esta etapa.
class ServicioAvisosLocal implements ServicioAvisos {
  ServicioAvisosLocal([FlutterLocalNotificationsPlugin? complemento])
    : _complemento = complemento ?? FlutterLocalNotificationsPlugin();

  static const String _canalId = 'vencimientos';
  static const String _canalNombre = 'Vencimientos de préstamos';
  static const String _canalDescripcion =
      'Avisos de los préstamos que están por vencer.';

  final FlutterLocalNotificationsPlugin _complemento;

  bool _inicializado = false;

  @override
  Future<void> inicializar() async {
    if (_inicializado) return;

    datos_zonas.initializeTimeZones();
    await _usarZonaDelDispositivo();

    await _complemento.initialize(
      settings: const InitializationSettings(
        android: AndroidInitializationSettings('@mipmap/ic_launcher'),
      ),
    );

    await _androide?.createNotificationChannel(
      const AndroidNotificationChannel(
        _canalId,
        _canalNombre,
        description: _canalDescripcion,
        importance: Importance.defaultImportance,
      ),
    );

    _inicializado = true;
  }

  /// Sin la zona del dispositivo, los avisos se programarían contra UTC y aparecerían
  /// corridos varias horas. Si el identificador que informa el sistema no está en la
  /// base de zonas horarias, se deja UTC antes que impedir el arranque.
  Future<void> _usarZonaDelDispositivo() async {
    try {
      final zona = await FlutterTimezone.getLocalTimezone();
      tz.setLocalLocation(tz.getLocation(zona.identifier));
    } on Object {
      tz.setLocalLocation(tz.UTC);
    }
  }

  @override
  Future<bool> pedirPermiso() async =>
      await _androide?.requestNotificationsPermission() ?? false;

  @override
  Future<bool> estanHabilitados() async =>
      await _androide?.areNotificationsEnabled() ?? false;

  @override
  Future<void> reprogramar(List<AvisoVencimiento> avisos) async {
    await inicializar();
    // Se cancela todo y se vuelve a programar: así un préstamo renovado o devuelto no
    // deja atrás un aviso que ya no corresponde.
    await _complemento.cancelAll();

    for (final aviso in avisos) {
      await _complemento.zonedSchedule(
        id: aviso.id,
        title: aviso.titulo,
        body: aviso.cuerpo,
        scheduledDate: tz.TZDateTime.from(aviso.momento, tz.local),
        notificationDetails: const NotificationDetails(
          android: AndroidNotificationDetails(
            _canalId,
            _canalNombre,
            channelDescription: _canalDescripcion,
            importance: Importance.defaultImportance,
            priority: Priority.defaultPriority,
          ),
        ),
        // Inexacto a propósito: alcanza para un aviso de vencimiento y evita pedir
        // el permiso de alarmas exactas, que Android restringe cada vez más.
        androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
        payload: '${aviso.idPrestamo}',
      );
    }
  }

  @override
  Future<void> cancelarTodo() async {
    // Se inicializa primero: cancelar antes de que el complemento esté listo falla,
    // y esto puede llamarse apenas arranca la aplicación o al cerrar sesión.
    await inicializar();
    await _complemento.cancelAll();
  }

  AndroidFlutterLocalNotificationsPlugin? get _androide =>
      _complemento
          .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin
          >();
}

/// Implementación inerte, para las pruebas y para cuando la plataforma no soporta
/// notificaciones. Registra lo que se le pide pero no toca el dispositivo.
class ServicioAvisosNulo implements ServicioAvisos {
  ServicioAvisosNulo({this.permiso = false});

  /// Qué responder cuando se pide el permiso, para poder probar los dos caminos.
  final bool permiso;

  final List<AvisoVencimiento> programados = [];

  @override
  Future<void> inicializar() async {}

  @override
  Future<bool> pedirPermiso() async => permiso;

  @override
  Future<bool> estanHabilitados() async => permiso;

  @override
  Future<void> reprogramar(List<AvisoVencimiento> avisos) async {
    programados
      ..clear()
      ..addAll(avisos);
  }

  @override
  Future<void> cancelarTodo() async => programados.clear();
}
