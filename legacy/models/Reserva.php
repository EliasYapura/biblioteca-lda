<?php
require_once __DIR__ . '/../utils/fecha_helper.php';

// Modelo de reserva
class Reserva
{
    private $conn;
    private $table_name = "reservas";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // ====================================
    // CONSULTAS Y LISTADOS
    // ====================================

    /**
     * Listar reservas con filtros opcionales
     */
    public function listar($filtros = [])
    {
        $query = "SELECT r.*, 
                         s.apellido, s.nombres, s.dni,
                         e.codigo_ejemplar,
                         l.titulo, l.autor, l.isbn
                  FROM reservas r
                  INNER JOIN socios s ON r.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE 1=1";

        // Filtro por estado
        if (isset($filtros['estado'])) {
            $query .= " AND r.estado = :estado";
        }

        // Filtro por socio
        if (isset($filtros['id_socio'])) {
            $query .= " AND r.id_socio = :id_socio";
        }

        // Filtro por fecha de inicio
        if (isset($filtros['fecha_inicio'])) {
            $query .= " AND DATE(r.fecha_inicio) = :fecha_inicio";
        }

        $query .= " ORDER BY r.fecha_inicio DESC, r.fecha_creacion DESC";

        $stmt = $this->conn->prepare($query);

        if (isset($filtros['estado'])) {
            $stmt->bindParam(':estado', $filtros['estado']);
        }
        if (isset($filtros['id_socio'])) {
            $stmt->bindParam(':id_socio', $filtros['id_socio']);
        }
        if (isset($filtros['fecha_inicio'])) {
            $stmt->bindParam(':fecha_inicio', $filtros['fecha_inicio']);
        }

        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener reserva por ID
     */
    public function obtenerPorId($id)
    {
        $query = "SELECT r.*, 
                         s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                         e.codigo_ejemplar, e.observacion as obs_ejemplar,
                         l.titulo, l.autor, l.isbn, l.editorial, l.id_libro
                  FROM reservas r
                  INNER JOIN socios s ON r.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE r.id_reserva = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener reservas pendientes de un socio
     */
    public function obtenerPendientesPorSocio($id_socio)
    {
        return $this->listar([
            'id_socio' => $id_socio,
            'estado' => 'pendiente'
        ]);
    }

    /**
     * Contar reservas pendientes de un socio
     */
    public function contarPendientesPorSocio($id_socio)
    {
        $query = "SELECT COUNT(*) as total FROM reservas 
                  WHERE id_socio = :id_socio AND estado = 'pendiente'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$row['total'];
    }

    /**
     * Obtener reservas para el día actual (para informe)
     */
    public function obtenerReservasDelDia($fecha = null)
    {
        if (!$fecha) {
            $fecha = date('Y-m-d');
        }

        $query = "SELECT r.*, 
                         s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                         e.codigo_ejemplar,
                         l.titulo, l.autor
                  FROM reservas r
                  INNER JOIN socios s ON r.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE r.estado = 'pendiente'
                  AND DATE(r.fecha_inicio) = :fecha
                  ORDER BY r.fecha_inicio";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener reservas vencidas (no retiradas en fecha de inicio)
     */
    public function obtenerReservasVencidas()
    {
        $query = "SELECT r.*, 
                         s.apellido, s.nombres, s.dni,
                         e.codigo_ejemplar,
                         l.titulo, l.autor
                  FROM reservas r
                  INNER JOIN socios s ON r.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE r.estado = 'pendiente'
                  AND DATE(r.fecha_inicio) < CURDATE()
                  ORDER BY r.fecha_inicio";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // ====================================
    // VALIDACIONES
    // ====================================

    /**
     * Verificar si un socio puede realizar una reserva
     * Retorna array con 'puede' (bool) y 'errores' (array)
     */
    public function puedeRealizarReserva($id_socio, $id_ejemplar, $fecha_inicio, $fecha_fin)
    {
        $errores = [];

        // 1. Verificar que el socio no esté sancionado
        if ($this->socioEstaSancionado($id_socio)) {
            $errores[] = 'El socio está sancionado y no puede realizar reservas';
        }

        // 2. Verificar que no tenga préstamos vencidos
        if ($this->tienePrestamosVencidos($id_socio)) {
            $errores[] = 'El socio tiene préstamos vencidos sin devolver';
        }

        // 3. Verificar disponibilidad del ejemplar en el rango de fechas
        if (!ejemplarDisponibleEnRango($this->conn, $id_ejemplar, $fecha_inicio, $fecha_fin)) {
            $errores[] = 'El ejemplar no está disponible en el rango de fechas seleccionado';
        }

        // 4. Verificar que la combinación de préstamos activos + libros a retirar no supere 3
        $prestamos_activos = $this->contarPrestamosActivosSocio($id_socio);

        // Contar cuántos libros retiraría en la fecha de inicio de la reserva
        $libros_a_retirar = 1; // La reserva actual

        if (($prestamos_activos + $libros_a_retirar) > 3) {
            $errores[] = 'Al momento de retirar la reserva, el socio superaría el límite de 3 libros';
        }

        // 5. Verificar que no tenga ya una reserva pendiente del mismo libro
        if ($this->socioTieneLibroReservado($id_socio, $id_ejemplar)) {
            $errores[] = 'El socio ya tiene una reserva pendiente de este libro';
        }

        return [
            'puede' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Verificar si socio está sancionado
     */
    private function socioEstaSancionado($id_socio)
    {
        $query = "SELECT sancionado FROM socios WHERE id_socio = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_socio);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && $row['sancionado'] == 1;
    }

    /**
     * Verificar si socio tiene préstamos vencidos
     */
    private function tienePrestamosVencidos($id_socio)
    {
        $query = "SELECT COUNT(*) as total FROM prestamos 
                  WHERE id_socio = :id 
                  AND estado = 'activo'
                  AND fecha_vencimiento < NOW()";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_socio);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    /**
     * Contar préstamos activos de un socio
     */
    private function contarPrestamosActivosSocio($id_socio)
    {
        $query = "SELECT COUNT(*) as total FROM prestamos 
                  WHERE id_socio = :id_socio AND estado = 'activo'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$row['total'];
    }

    /**
     * Verificar si socio ya tiene el mismo libro reservado (pendiente)
     */
    private function socioTieneLibroReservado($id_socio, $id_ejemplar)
    {
        // Obtener el id_libro del ejemplar
        $query_libro = "SELECT id_libro FROM ejemplares WHERE id_ejemplar = :id_ejemplar";
        $stmt = $this->conn->prepare($query_libro);
        $stmt->bindParam(':id_ejemplar', $id_ejemplar);
        $stmt->execute();
        $ejemplar = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ejemplar) {
            return false;
        }

        $id_libro = $ejemplar['id_libro'];

        // Verificar si tiene reserva pendiente de ese libro
        $query = "SELECT COUNT(*) as total FROM reservas r
                  INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                  WHERE r.id_socio = :id_socio 
                  AND e.id_libro = :id_libro
                  AND r.estado = 'pendiente'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->bindParam(':id_libro', $id_libro);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    // ====================================
    // OPERACIONES
    // ====================================

    /**
     * Crear nueva reserva
     */
    public function crear($datos)
    {
        try {
            $this->conn->beginTransaction();

            $query = "INSERT INTO reservas 
                      (id_socio, id_ejemplar, fecha_inicio, fecha_fin) 
                      VALUES 
                      (:id_socio, :id_ejemplar, :fecha_inicio, :fecha_fin)";

            $stmt = $this->conn->prepare($query);

            $stmt->bindParam(':id_socio', $datos['id_socio']);
            $stmt->bindParam(':id_ejemplar', $datos['id_ejemplar']);
            $stmt->bindParam(':fecha_inicio', $datos['fecha_inicio']);
            $stmt->bindParam(':fecha_fin', $datos['fecha_fin']);

            $stmt->execute();
            $id_reserva = $this->conn->lastInsertId();

            // Cambiar estado del ejemplar a 'reservado'
            $this->cambiarEstadoEjemplar($datos['id_ejemplar'], 'reservado');

            $this->conn->commit();
            return $id_reserva;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Ejecutar reserva (convertir a préstamo cuando el socio retira los libros)
     */
    public function ejecutar($id_reserva)
    {
        try {
            $this->conn->beginTransaction();

            $reserva = $this->obtenerPorId($id_reserva);

            if (!$reserva || $reserva['estado'] != 'pendiente') {
                $this->conn->rollBack();
                return false;
            }

            $fecha_retiro = new DateTime();

            // Calcular fecha de vencimiento basada en fecha_fin de la reserva
            $fecha_fin_reserva = new DateTime($reserva['fecha_fin']);

            // El préstamo vence en la fecha_fin de la reserva a las 18:00
            $fecha_fin_reserva->setTime(18, 0, 0);

            // Crear el préstamo
            require_once __DIR__ . '/Prestamo.php';
            $prestamo = new Prestamo($this->conn);

            $datos_prestamo = [
                'id_socio' => $reserva['id_socio'],
                'id_ejemplar' => $reserva['id_ejemplar'],
                'tipo' => 'normal',
                'fecha_retiro' => $fecha_retiro->format('Y-m-d H:i:s'),
                'id_reserva' => $id_reserva
            ];

            // Crear préstamo con fecha de vencimiento personalizada
            $query = "INSERT INTO prestamos 
                      (id_socio, id_ejemplar, tipo, fecha_retiro, fecha_vencimiento, id_reserva) 
                      VALUES 
                      (:id_socio, :id_ejemplar, :tipo, :fecha_retiro, :fecha_vencimiento, :id_reserva)";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_socio', $datos_prestamo['id_socio']);
            $stmt->bindParam(':id_ejemplar', $datos_prestamo['id_ejemplar']);
            $stmt->bindParam(':tipo', $datos_prestamo['tipo']);
            $stmt->bindValue(':fecha_retiro', $fecha_retiro->format('Y-m-d H:i:s'));
            $stmt->bindValue(':fecha_vencimiento', $fecha_fin_reserva->format('Y-m-d H:i:s'));
            $stmt->bindParam(':id_reserva', $id_reserva);
            $stmt->execute();

            // Actualizar reserva como ejecutada
            $query = "UPDATE reservas 
                      SET estado = 'ejecutada',
                          fecha_retiro = :fecha_retiro
                      WHERE id_reserva = :id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':fecha_retiro', $fecha_retiro->format('Y-m-d H:i:s'));
            $stmt->bindParam(':id', $id_reserva);
            $stmt->execute();

            // Cambiar estado del ejemplar a 'prestado'
            $this->cambiarEstadoEjemplar($reserva['id_ejemplar'], 'prestado');

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Cancelar reserva
     */
    public function cancelar($id_reserva, $motivo)
    {
        try {
            $this->conn->beginTransaction();

            $reserva = $this->obtenerPorId($id_reserva);

            if (!$reserva) {
                $this->conn->rollBack();
                return false;
            }

            $fecha_cancelacion = new DateTime();

            $query = "UPDATE reservas 
                      SET estado = 'cancelada',
                          fecha_cancelacion = :fecha_cancelacion,
                          motivo_cancelacion = :motivo
                      WHERE id_reserva = :id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':fecha_cancelacion', $fecha_cancelacion->format('Y-m-d H:i:s'));
            $stmt->bindParam(':motivo', $motivo);
            $stmt->bindParam(':id', $id_reserva);
            $stmt->execute();

            // Cambiar estado del ejemplar a 'disponible'
            $this->cambiarEstadoEjemplar($reserva['id_ejemplar'], 'disponible');

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Cambiar estado de ejemplar
     */
    private function cambiarEstadoEjemplar($id_ejemplar, $estado)
    {
        $query = "UPDATE ejemplares SET estado = :estado WHERE id_ejemplar = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':id', $id_ejemplar);
        return $stmt->execute();
    }
}
