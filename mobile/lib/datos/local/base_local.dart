import '../../core/reglas/dias_habiles.dart';
import '../modelos/ejemplar.dart';
import '../modelos/libro.dart';
import '../modelos/prestamo.dart';
import '../modelos/reserva.dart';
import '../modelos/socio.dart';
import '../modelos/solicitud_renovacion.dart';
import '../modelos/usuario.dart';

/// Base de datos en memoria con datos ficticios de demostración (RNF-06).
///
/// Replica el esquema del backend Laravel: socios, usuarios, libros, ejemplares,
/// préstamos y reservas, con las mismas relaciones. Es la fuente de datos de la Etapa 2;
/// en la Etapa 3 las implementaciones de repositorio que la usan se reemplazan por las
/// que consultan la API, sin tocar las pantallas.
///
/// Las colecciones son mutables a propósito: las operaciones que hace el socio durante
/// la demostración (reservar, cancelar, renovar) tienen que verse reflejadas. Al cerrar
/// la aplicación se pierden, igual que cualquier dato de prueba.
///
/// Ninguna contraseña vive acá. La clave de la cuenta de demostración se pasa al
/// ejecutar, con `--dart-define=CLAVE_DEMO=...` (ver README del proyecto).
class BaseLocal {
  BaseLocal._({
    required this.socios,
    required this.usuarios,
    required this.libros,
    required this.ejemplares,
    required this.prestamos,
    required this.reservas,
    required this.solicitudes,
  });

  final List<Socio> socios;
  final List<Usuario> usuarios;
  final List<Libro> libros;
  final List<Ejemplar> ejemplares;
  final List<Prestamo> prestamos;
  final List<Reserva> reservas;
  final List<SolicitudRenovacion> solicitudes;

  /// Identificadores siguientes, para las altas que haga el socio en la demostración.
  int _proximoIdReserva = 100;
  int _proximoIdUsuario = 100;
  int _proximoIdSolicitud = 100;

  int nuevoIdReserva() => _proximoIdReserva++;

  int nuevoIdUsuario() => _proximoIdUsuario++;

  int nuevoIdSolicitud() => _proximoIdSolicitud++;

  // --- Búsquedas de apoyo -------------------------------------------------------

  Socio? socioPorId(int id) =>
      socios.where((s) => s.idSocio == id).firstOrNull;

  Socio? socioPorDni(String dni) =>
      socios.where((s) => s.dni == dni).firstOrNull;

  Usuario? usuarioPorNombre(String nombre) => usuarios
      .where((u) => u.nombreUsuario.toLowerCase() == nombre.toLowerCase())
      .firstOrNull;

  Usuario? usuarioDeSocio(int idSocio) =>
      usuarios.where((u) => u.idSocio == idSocio).firstOrNull;

  Libro? libroPorId(int id) => libros.where((l) => l.idLibro == id).firstOrNull;

  Ejemplar? ejemplarPorId(int id) =>
      ejemplares.where((e) => e.idEjemplar == id).firstOrNull;

  List<Ejemplar> ejemplaresDeLibro(int idLibro) =>
      ejemplares.where((e) => e.idLibro == idLibro && e.activo).toList();

  List<Prestamo> prestamosDeSocio(int idSocio) =>
      prestamos.where((p) => p.idSocio == idSocio).toList();

  List<Reserva> reservasDeSocio(int idSocio) =>
      reservas.where((r) => r.idSocio == idSocio).toList();

  List<SolicitudRenovacion> solicitudesDeSocio(int idSocio) =>
      solicitudes.where((s) => s.idSocio == idSocio).toList();

  /// Reemplaza un ejemplar por su versión modificada.
  void actualizarEjemplar(Ejemplar ejemplar) {
    final i = ejemplares.indexWhere((e) => e.idEjemplar == ejemplar.idEjemplar);
    if (i != -1) ejemplares[i] = ejemplar;
  }

  void actualizarPrestamo(Prestamo prestamo) {
    final i = prestamos.indexWhere((p) => p.idPrestamo == prestamo.idPrestamo);
    if (i != -1) prestamos[i] = prestamo;
  }

  void actualizarReserva(Reserva reserva) {
    final i = reservas.indexWhere((r) => r.idReserva == reserva.idReserva);
    if (i != -1) reservas[i] = reserva;
  }

  // --- Siembra ------------------------------------------------------------------

  /// Construye la base con datos ficticios, con las fechas calculadas a partir de hoy
  /// para que la demostración siempre muestre un escenario coherente.
  factory BaseLocal.sembrada({DateTime? hoy}) {
    final ahora = hoy ?? DateTime.now();
    final hoyCero = DateTime(ahora.year, ahora.month, ahora.day);

    final socios = <Socio>[
      Socio(
        idSocio: 1,
        apellido: 'Ramírez',
        nombres: 'Lucía Belén',
        dni: '41222333',
        domicilio: 'Pasaje Los Álamos 145',
        localidad: 'Caleta Olivia',
        provincia: 'Santa Cruz',
        telefono: '297 400 1122',
        correo: 'lucia.ramirez@ejemplo.test',
        tipo: TipoSocio.alumno,
        carrerasOMaterias: 'Ingeniería en Sistemas',
        fechaAlta: hoyCero.subtract(const Duration(days: 420)),
      ),
      // Socio sin cuenta: sirve para demostrar el registro (RF-01).
      Socio(
        idSocio: 2,
        apellido: 'Quiroga',
        nombres: 'Martín Ezequiel',
        dni: '29888777',
        domicilio: 'Av. Independencia 2140',
        localidad: 'Caleta Olivia',
        provincia: 'Santa Cruz',
        telefono: '297 400 3344',
        correo: 'martin.quiroga@ejemplo.test',
        tipo: TipoSocio.profesor,
        carrerasOMaterias: 'Algoritmos I, Estructuras de Datos',
        fechaAlta: hoyCero.subtract(const Duration(days: 980)),
      ),
      // Socio sancionado: sirve para demostrar los impedimentos.
      Socio(
        idSocio: 3,
        apellido: 'Sosa',
        nombres: 'Camila',
        dni: '43111999',
        domicilio: 'Calle 9 de Julio 870',
        localidad: 'Caleta Olivia',
        provincia: 'Santa Cruz',
        telefono: '297 400 5566',
        correo: 'camila.sosa@ejemplo.test',
        tipo: TipoSocio.alumno,
        carrerasOMaterias: 'Ingeniería Química',
        sancionado: true,
        sancionesAcumuladas: 1,
        fechaAlta: hoyCero.subtract(const Duration(days: 260)),
      ),
      // Socio suspendido: acumuló el tope de sanciones. Sirve para demostrar que la
      // cuenta sigue accesible pero sin poder operar, y que la suspensión tiene fecha
      // de fin.
      Socio(
        idSocio: 4,
        apellido: 'Luna',
        nombres: 'Diego Alberto',
        dni: '38555444',
        domicilio: 'Barrio Rotario, casa 12',
        localidad: 'Caleta Olivia',
        provincia: 'Santa Cruz',
        telefono: '297 400 7788',
        correo: 'diego.luna@ejemplo.test',
        tipo: TipoSocio.alumno,
        carrerasOMaterias: 'Ingeniería en Sistemas',
        sancionado: true,
        sancionesAcumuladas: 3,
        suspendidoHasta: hoyCero.add(const Duration(days: 18)),
        fechaAlta: hoyCero.subtract(const Duration(days: 640)),
      ),
    ];

    final usuarios = <Usuario>[
      Usuario(
        idUsuario: 1,
        nombreUsuario: 'lramirez',
        rol: RolUsuario.socio,
        idSocio: 1,
        fechaCreacion: hoyCero.subtract(const Duration(days: 418)),
      ),
      Usuario(
        idUsuario: 2,
        nombreUsuario: 'csosa',
        rol: RolUsuario.socio,
        idSocio: 3,
        fechaCreacion: hoyCero.subtract(const Duration(days: 255)),
      ),
      // Cuenta de personal. No puede usar la aplicación —es exclusiva del rol
      // Socio— y está sembrada justamente para poder demostrarlo: al ingresar con
      // ella, la aplicación explica que la gestión se hace desde el sistema web.
      Usuario(
        idUsuario: 3,
        nombreUsuario: 'admin',
        rol: RolUsuario.administrador,
        fechaCreacion: hoyCero.subtract(const Duration(days: 1000)),
      ),
      Usuario(
        idUsuario: 4,
        nombreUsuario: 'dluna',
        rol: RolUsuario.socio,
        idSocio: 4,
        fechaCreacion: hoyCero.subtract(const Duration(days: 630)),
      ),
    ];

    // titulo, isbn, autor, edicion, editorial, disciplina, ejemplares, prefijo, díasAlta
    const catalogo = <List<Object>>[
      [
        'Fundamentos de Algoritmos',
        '978-987-0100-01-4',
        'Arrieta, Hernán',
        '3.ª edición',
        'Editorial Austral',
        'Algoritmos',
        3,
        'ALG',
        540,
      ],
      [
        'Bases de Datos Relacionales en Profundidad',
        '978-987-0100-02-1',
        'Ferreyra, Noelia',
        '2.ª edición',
        'Ediciones del Sur',
        'Bases de datos',
        2,
        'BDD',
        500,
      ],
      [
        'Redes de Computadoras Aplicadas',
        '978-987-0100-03-8',
        'Maidana, Pablo',
        '1.ª edición',
        'Editorial Patagonia',
        'Redes',
        2,
        'RED',
        460,
      ],
      [
        'Ingeniería de Software Práctica',
        '978-987-0100-04-5',
        'Villalba, Soledad',
        '4.ª edición',
        'Editorial Austral',
        'Ingeniería de software',
        3,
        'ISW',
        400,
      ],
      [
        'Cálculo Numérico para Ingeniería',
        '978-987-0100-05-2',
        'Bustos, Ricardo',
        '2.ª edición',
        'Ediciones del Sur',
        'Matemática',
        2,
        'CNU',
        360,
      ],
      [
        'Álgebra Lineal Aplicada',
        '978-987-0100-06-9',
        'Peralta, Andrea',
        '1.ª edición',
        'Editorial Patagonia',
        'Matemática',
        1,
        'ALI',
        300,
      ],
      [
        'Sistemas Operativos Modernos',
        '978-987-0100-07-6',
        'Cardozo, Esteban',
        '5.ª edición',
        'Editorial Austral',
        'Sistemas operativos',
        2,
        'SOP',
        240,
      ],
      [
        'Programación Orientada a Objetos',
        '978-987-0100-08-3',
        'Ledesma, Valeria',
        '3.ª edición',
        'Ediciones del Sur',
        'Programación',
        4,
        'POO',
        180,
      ],
      [
        'Arquitectura de Computadoras',
        '978-987-0100-09-0',
        'Ojeda, Gustavo',
        '2.ª edición',
        'Editorial Patagonia',
        'Arquitectura',
        1,
        'ARQ',
        90,
      ],
      [
        'Estadística para Sistemas de Información',
        '978-987-0100-10-6',
        'Navarro, Mariela',
        '1.ª edición',
        'Editorial Austral',
        'Matemática',
        2,
        'EST',
        20,
      ],
      [
        'Seguridad en Aplicaciones Web',
        '978-987-0100-11-3',
        'Aguirre, Tomás',
        '1.ª edición',
        'Ediciones del Sur',
        'Seguridad',
        2,
        'SEG',
        8,
      ],
      [
        'Desarrollo de Aplicaciones Móviles',
        '978-987-0100-12-0',
        'Benítez, Rocío',
        '1.ª edición',
        'Editorial Patagonia',
        'Programación',
        3,
        'MOV',
        3,
      ],
    ];

    final libros = <Libro>[];
    final ejemplares = <Ejemplar>[];
    var idEjemplar = 1;

    for (var i = 0; i < catalogo.length; i++) {
      final fila = catalogo[i];
      final cantidad = fila[6] as int;
      final prefijo = fila[7] as String;
      final fechaAlta = hoyCero.subtract(Duration(days: fila[8] as int));

      libros.add(
        Libro(
          idLibro: i + 1,
          titulo: fila[0] as String,
          isbn: fila[1] as String,
          autor: fila[2] as String,
          edicion: fila[3] as String,
          editorial: fila[4] as String,
          disciplina: fila[5] as String,
          cantidadEjemplares: cantidad,
          fechaAlta: fechaAlta,
          descripcion:
              'Libro ficticio de los datos de demostración, de la disciplina '
              '${fila[5]}.',
          // Dos destacados, para que el filtro tenga qué mostrar.
          destacado: i == 1 || i == 4,
        ),
      );

      for (var n = 1; n <= cantidad; n++) {
        ejemplares.add(
          Ejemplar(
            idEjemplar: idEjemplar++,
            idLibro: i + 1,
            codigoEjemplar: '$prefijo-${n.toString().padLeft(3, '0')}',
            estado: EstadoEjemplar.disponible,
            fechaAlta: fechaAlta,
          ),
        );
      }
    }

    final prestamos = <Prestamo>[];
    final reservas = <Reserva>[];

    // Préstamo activo renovable: retirado hace 4 días, vence en 3.
    final retiro1 = hoyCero.subtract(const Duration(days: 4));
    prestamos.add(
      Prestamo(
        idPrestamo: 1,
        idSocio: 1,
        idEjemplar: _primerEjemplarDe(ejemplares, 1),
        tipo: TipoPrestamo.normal,
        fechaRetiro: retiro1,
        fechaVencimiento: DiasHabiles.calcularFechaVencimiento(retiro1),
        estado: EstadoPrestamo.activo,
      ),
    );

    // Préstamo activo ya renovado: no se puede renovar otra vez.
    final retiro2 = hoyCero.subtract(const Duration(days: 9));
    prestamos.add(
      Prestamo(
        idPrestamo: 2,
        idSocio: 1,
        idEjemplar: _primerEjemplarDe(ejemplares, 8),
        tipo: TipoPrestamo.normal,
        fechaRetiro: retiro2,
        fechaVencimiento: DiasHabiles.calcularFechaVencimiento(
          hoyCero.subtract(const Duration(days: 2)),
        ),
        renovado: true,
        estado: EstadoPrestamo.activo,
      ),
    );

    // Historial: dos préstamos devueltos.
    final retiro3 = hoyCero.subtract(const Duration(days: 60));
    prestamos.add(
      Prestamo(
        idPrestamo: 3,
        idSocio: 1,
        idEjemplar: _primerEjemplarDe(ejemplares, 4),
        tipo: TipoPrestamo.normal,
        fechaRetiro: retiro3,
        fechaVencimiento: DiasHabiles.calcularFechaVencimiento(retiro3),
        fechaDevolucion: hoyCero.subtract(const Duration(days: 52)),
        renovado: true,
        estado: EstadoPrestamo.devuelto,
      ),
    );

    final retiro4 = hoyCero.subtract(const Duration(days: 120));
    prestamos.add(
      Prestamo(
        idPrestamo: 4,
        idSocio: 1,
        idEjemplar: _primerEjemplarDe(ejemplares, 5),
        tipo: TipoPrestamo.normal,
        fechaRetiro: retiro4,
        fechaVencimiento: DiasHabiles.calcularFechaVencimiento(retiro4),
        fechaDevolucion: hoyCero.subtract(const Duration(days: 113)),
        estado: EstadoPrestamo.devuelto,
      ),
    );

    // Reserva cancelada, para que el historial no esté vacío.
    final inicioCancelada = hoyCero.subtract(const Duration(days: 30));
    reservas.add(
      Reserva(
        idReserva: 1,
        idSocio: 1,
        idEjemplar: _primerEjemplarDe(ejemplares, 7),
        fechaInicio: inicioCancelada,
        fechaFin: DiasHabiles.calcularFechaVencimiento(inicioCancelada),
        estado: EstadoReserva.cancelada,
        fechaCancelacion: hoyCero.subtract(const Duration(days: 28)),
        motivoCancelacion: 'No retiró el ejemplar en la fecha comprometida.',
        fechaCreacion: hoyCero.subtract(const Duration(days: 33)),
      ),
    );

    // Solicitud ya resuelta, para que el socio vea cómo se informa la respuesta de la
    // biblioteca cuando rechaza un pedido.
    final solicitudes = <SolicitudRenovacion>[
      SolicitudRenovacion(
        idSolicitud: 1,
        idPrestamo: 3,
        idSocio: 1,
        fechaSolicitud: hoyCero.subtract(const Duration(days: 56)),
        estado: EstadoSolicitud.rechazada,
        fechaResolucion: hoyCero.subtract(const Duration(days: 55)),
        motivoResolucion:
            'El ejemplar tenía una reserva pendiente de otro socio.',
      ),
    ];

    final base = BaseLocal._(
      socios: socios,
      usuarios: usuarios,
      libros: libros,
      ejemplares: ejemplares,
      prestamos: prestamos,
      reservas: reservas,
      solicitudes: solicitudes,
    );

    // Los ejemplares con préstamo activo no están disponibles.
    for (final prestamo in prestamos.where((p) => p.estaActivo)) {
      final ejemplar = base.ejemplarPorId(prestamo.idEjemplar);
      if (ejemplar != null) {
        base.actualizarEjemplar(
          ejemplar.copiarCon(estado: EstadoEjemplar.prestado),
        );
      }
    }

    return base;
  }

  /// Primer ejemplar del libro indicado, dentro de la lista recién sembrada.
  static int _primerEjemplarDe(List<Ejemplar> ejemplares, int idLibro) =>
      ejemplares.firstWhere((e) => e.idLibro == idLibro).idEjemplar;
}
