import '../modelos/socio.dart';
import '../modelos/usuario.dart';

/// Sesión abierta: la cuenta y el socio al que pertenece.
class Sesion {
  const Sesion({required this.usuario, required this.socio});

  final Usuario usuario;
  final Socio socio;
}

/// Contrato de acceso y registro (RF-01, RF-02).
///
/// Lo cumplen la implementación sobre la API, con autenticación por token, y la local
/// sobre datos ficticios. Las pantallas de ingreso y registro no saben cuál se usa.
abstract interface class SesionRepositorio {
  /// Sesión activa, o `null` si no hay ninguna.
  Sesion? get sesionActual;

  /// Avisa cada vez que la sesión cambia, para que la guarda de rutas reaccione.
  Stream<Sesion?> get cambios;

  /// Restaura la sesión guardada en el dispositivo, si hay alguna y sigue siendo válida.
  ///
  /// Devuelve `null` si no hay ninguna o si ya no vale. Lanza [SinConexionExcepcion] o
  /// [ErrorServidorExcepcion] si hay una guardada pero no se pudo verificar: en ese caso
  /// la conserva, para volver a intentarlo.
  ///
  /// Con una sesión abierta, sirve también para traer los datos de la cuenta al día.
  Future<Sesion?> restaurar();

  /// Ingresa con usuario y contraseña (RF-02).
  ///
  /// Lanza [CredencialesInvalidasExcepcion] con un mensaje genérico tanto si el usuario
  /// no existe como si la contraseña no coincide, para no permitir enumerar cuentas, y
  /// [AccesoDenegadoExcepcion] si la cuenta es del personal o está inhabilitada.
  Future<Sesion> ingresar({
    required String nombreUsuario,
    required String password,
  });

  /// Verifica que el DNI y el correo correspondan a un socio activo que todavía no
  /// tiene cuenta (primer paso de RF-01).
  ///
  /// Pide dos datos de la ficha porque el DNI solo no es secreto: con él, cualquiera
  /// podría crear la cuenta de otro socio. Lanza [ReglaNegocioExcepcion] con un mensaje
  /// genérico ante cualquier rechazo, para no revelar qué DNI son de socios.
  Future<void> verificarIdentidad({required String dni, required String correo});

  /// Crea la cuenta del socio verificado y deja la sesión cerrada (RF-01). La
  /// verificación se repite: el primer paso no deja nada guardado.
  Future<void> registrar({
    required String dni,
    required String correo,
    required String nombreUsuario,
    required String password,
  });

  /// Cierra la sesión: avisa al servidor para que revoque el token y lo borra del
  /// dispositivo. Si el aviso falla —sin conexión, por ejemplo— la sesión se cierra
  /// igual en el teléfono.
  Future<void> cerrarSesion();

  /// Olvida la sesión en el dispositivo sin avisar al servidor. Es para cuando el
  /// servidor ya la rechazó: el token venció o lo revocaron.
  Future<void> descartar();
}
