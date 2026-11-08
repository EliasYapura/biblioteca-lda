/// Error de regla de negocio: la operación es válida como pedido, pero las reglas de la
/// biblioteca no la permiten.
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
/// existe es el usuario o la contraseña.
class CredencialesInvalidasExcepcion implements Exception {
  const CredencialesInvalidasExcepcion([
    this.mensaje = 'Usuario o contraseña incorrectos.',
  ]);

  final String mensaje;

  @override
  String toString() => 'CredencialesInvalidasExcepcion: $mensaje';
}

/// No se encontró el recurso pedido.
class NoEncontradoExcepcion implements Exception {
  const NoEncontradoExcepcion(this.mensaje);

  final String mensaje;

  @override
  String toString() => 'NoEncontradoExcepcion: $mensaje';
}
