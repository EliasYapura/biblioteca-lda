/// Errores de la capa de datos.
///
/// Las pantallas sólo conocen estas excepciones, nunca códigos HTTP: da lo mismo que el
/// error venga de la API o de la implementación local. Cada una corresponde a un
/// `codigo` del contrato de la API (docs/api-contrato.md, sección 2).
library;

/// Error de regla de negocio: la operación es válida como pedido, pero las reglas de la
/// biblioteca no la permiten. API: `409 regla_negocio`.
///
/// Espejo de `App\Exceptions\ReglaNegocioException` del backend. Lleva una lista de
/// motivos porque una misma operación puede estar impedida por varias razones a la vez.
class ReglaNegocioExcepcion implements Exception {
  ReglaNegocioExcepcion(this.motivos);

  ReglaNegocioExcepcion.unica(String motivo) : motivos = [motivo];

  final List<String> motivos;

  String get mensaje => motivos.join(' ');

  @override
  String toString() => 'ReglaNegocioExcepcion: $mensaje';
}

/// Error de autenticación. El mensaje es siempre genérico, para no revelar si el que no
/// existe es el usuario o la contraseña. API: `401 credenciales_invalidas`.
class CredencialesInvalidasExcepcion implements Exception {
  const CredencialesInvalidasExcepcion([
    this.mensaje = 'Usuario o contraseña incorrectos.',
  ]);

  final String mensaje;

  @override
  String toString() => 'CredencialesInvalidasExcepcion: $mensaje';
}

/// No se encontró el recurso pedido. API: `404 no_encontrado`.
class NoEncontradoExcepcion implements Exception {
  const NoEncontradoExcepcion(this.mensaje);

  final String mensaje;

  @override
  String toString() => 'NoEncontradoExcepcion: $mensaje';
}

/// Los datos enviados tienen un formato inválido. API: `422 validacion`.
///
/// [errores] asocia cada campo con sus mensajes, para mostrarlos junto al campo.
class ValidacionExcepcion implements Exception {
  const ValidacionExcepcion(this.mensaje, this.errores);

  final String mensaje;
  final Map<String, List<String>> errores;

  /// Primer mensaje del campo, o `null` si el campo no tiene errores.
  String? de(String campo) => errores[campo]?.firstOrNull;

  @override
  String toString() => 'ValidacionExcepcion: $mensaje $errores';
}

/// El token venció o fue revocado: hay que volver a ingresar. API: `401 no_autenticado`.
class SesionVencidaExcepcion implements Exception {
  const SesionVencidaExcepcion([
    this.mensaje = 'La sesión venció. Es necesario ingresar nuevamente.',
  ]);

  final String mensaje;

  @override
  String toString() => 'SesionVencidaExcepcion: $mensaje';
}

/// La cuenta no puede hacer la operación: cuenta inhabilitada o permiso retirado. API:
/// `403` con [codigo] `cuenta_inhabilitada` o `prohibido`.
///
/// [soloSocios] no viene del servidor: lo decide la aplicación cuando ingresa una cuenta
/// del personal, que la API acepta pero que no tiene nada que hacer en la aplicación.
class AccesoDenegadoExcepcion implements Exception {
  const AccesoDenegadoExcepcion(this.codigo, this.mensaje);

  static const AccesoDenegadoExcepcion soloSocios = AccesoDenegadoExcepcion(
    'solo_socios',
    'La aplicación es para socios. El personal de la biblioteca trabaja desde el '
        'sistema web.',
  );

  final String codigo;
  final String mensaje;

  @override
  String toString() => 'AccesoDenegadoExcepcion($codigo): $mensaje';
}

/// Se superó un límite de intentos. API: `429 demasiados_intentos`.
class DemasiadosIntentosExcepcion implements Exception {
  const DemasiadosIntentosExcepcion(this.mensaje, {this.reintentarEn});

  final String mensaje;

  /// Cuánto esperar antes de volver a probar, si el servidor lo informó.
  final Duration? reintentarEn;

  @override
  String toString() => 'DemasiadosIntentosExcepcion: $mensaje';
}

/// No hubo respuesta: sin red, servidor apagado o demasiado lento.
class SinConexionExcepcion implements Exception {
  const SinConexionExcepcion([
    this.mensaje =
        'No se pudo conectar con la biblioteca. Revisar la conexión e intentar de nuevo.',
  ]);

  final String mensaje;

  @override
  String toString() => 'SinConexionExcepcion: $mensaje';
}

/// El servidor respondió con un error inesperado (`500`) o con algo que no es el JSON
/// del contrato.
class ErrorServidorExcepcion implements Exception {
  const ErrorServidorExcepcion([
    this.mensaje = 'Ocurrió un error en el servidor. Intentar nuevamente más tarde.',
  ]);

  final String mensaje;

  @override
  String toString() => 'ErrorServidorExcepcion: $mensaje';
}

/// Mensaje para mostrar al usuario a partir de cualquier error de la capa de datos.
///
/// Un error que no es de esta lista es un defecto de la aplicación: no se muestra su
/// texto, que puede ser técnico, sino un mensaje genérico.
String mensajeDeError(Object error) => switch (error) {
  ReglaNegocioExcepcion(:final mensaje) => mensaje,
  CredencialesInvalidasExcepcion(:final mensaje) => mensaje,
  NoEncontradoExcepcion(:final mensaje) => mensaje,
  ValidacionExcepcion(:final mensaje) => mensaje,
  SesionVencidaExcepcion(:final mensaje) => mensaje,
  AccesoDenegadoExcepcion(:final mensaje) => mensaje,
  DemasiadosIntentosExcepcion(:final mensaje) => mensaje,
  SinConexionExcepcion(:final mensaje) => mensaje,
  ErrorServidorExcepcion(:final mensaje) => mensaje,
  _ => 'Ocurrió un error inesperado. Intentar nuevamente.',
};
