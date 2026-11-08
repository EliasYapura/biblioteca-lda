import '../modelos/socio.dart';
import '../modelos/usuario.dart';

/// Sesión abierta: la cuenta y el socio al que pertenece.
class Sesion {
  const Sesion({required this.usuario, required this.socio});

  final Usuario usuario;
  final Socio socio;
}

/// Contrato de acceso y registro.
///
/// En la Etapa 2 la sesión se resuelve contra datos locales. En la Etapa 3 esta misma
/// interfaz la implementa el cliente de la API con autenticación por token: las
/// pantallas de ingreso y registro no cambian.
abstract interface class SesionRepositorio {
  /// Sesión activa, o `null` si no hay ninguna.
  Sesion? get sesionActual;

  /// Avisa cada vez que la sesión cambia, para que la guarda de rutas reaccione.
  Stream<Sesion?> get cambios;

  /// Restaura la sesión guardada en el dispositivo, si hay alguna.
  Future<Sesion?> restaurar();

  /// Ingresa con usuario y contraseña (RF-02).
  ///
  /// Lanza [CredencialesInvalidasExcepcion] con un mensaje genérico tanto si el usuario
  /// no existe como si la contraseña no coincide, para no permitir enumerar cuentas.
  Future<Sesion> ingresar({
    required String nombreUsuario,
    required String password,
  });

  /// Verifica que un DNI corresponda a un socio activo que todavía no tiene cuenta
  /// (primer paso de RF-01).
  ///
  /// Lanza [ReglaNegocioExcepcion] con un mensaje genérico si el DNI no corresponde a
  /// un socio activo o si el socio ya tiene cuenta: los dos casos se informan igual
  /// para no revelar qué DNI están registrados.
  Future<void> verificarDni(String dni);

  /// Crea la cuenta del socio verificado y deja la sesión cerrada (RF-01).
  Future<void> registrar({
    required String dni,
    required String nombreUsuario,
    required String password,
  });

  Future<void> cerrarSesion();
}
