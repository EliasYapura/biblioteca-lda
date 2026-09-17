<?php
require_once __DIR__ . '/../utils/fecha_helper.php';

class Prestamo
{
    private $conn;
    private $table_name = "prestamos";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // ====================================
    // CONSULTAS Y LISTADOS
    // ====================================

    /**
     * Listar préstamos con filtros opcionales
     */
    public function listar($filtros = [])
    {
        $query = "SELECT p.*, 
                         s.apellido, s.nombres, s.dni,
                         e.codigo_ejemplar,
                         l.titulo, l.autor, l.isbn
                  FROM " . $this->table_name . " p
                  INNER JOIN socios s ON p.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE 1=1";

        // Filtro por estado
        if (isset($filtros['estado'])) {
            $query .= " AND p.estado = :estado";
        }

        // Filtro por socio
        if (isset($filtros['id_socio'])) {
            $query .= " AND p.id_socio = :id_socio";
        }

        // Filtro por tipo
        if (isset($filtros['tipo'])) {
            $query .= " AND p.tipo = :tipo";
        }

        $query .= " ORDER BY p.fecha_retiro DESC";

        $stmt = $this->conn->prepare($query);

        if (isset($filtros['estado'])) {
            $stmt->bindParam(':estado', $filtros['estado']);
        }
        if (isset($filtros['id_socio'])) {
            $stmt->bindParam(':id_socio', $filtros['id_socio']);
        }
        if (isset($filtros['tipo'])) {
            $stmt->bindParam(':tipo', $filtros['tipo']);
        }

        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener préstamo por ID
     */
    public function obtenerPorId($id)
    {
        $query = "SELECT p.*, 
                         s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                         e.codigo_ejemplar, e.observacion as obs_ejemplar,
                         l.titulo, l.autor, l.isbn, l.editorial
                  FROM " . $this->table_name . " p
                  INNER JOIN socios s ON p.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE p.id_prestamo = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener préstamos activos de un socio
     */
    public function obtenerActivosPorSocio($id_socio)
    {
        return $this->listar([
            'id_socio' => $id_socio,
            'estado' => 'activo'
        ]);
    }

    /**
     * Contar préstamos activos de un socio
     */
    public function contarActivosPorSocio($id_socio)
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE id_socio = :id_socio AND estado = 'activo'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$row['total'];
    }

    // ====================================
    // VALIDACIONES
    // ====================================

    /**
     * Verificar si un socio puede solicitar préstamo
     * Retorna array con 'puede' (bool) y 'motivo' (string)
     */
    public function puedeRealizarPrestamo($id_socio, $id_ejemplar)
    {
        $errores = [];

        // 1. Verificar que el socio no esté sancionado
        if ($this->socioEstaSancionado($id_socio)) {
            $errores[] = 'El socio está sancionado y no puede realizar préstamos';
        }

        // 2. Verificar que no tenga más de 3 libros prestados
        if ($this->contarActivosPorSocio($id_socio) >= 3) {
            $errores[] = 'El socio ya tiene 3 libros prestados (límite máximo)';
        }

        // 3. Verificar que no tenga préstamos vencidos
        if ($this->tienePrestamosVencidos($id_socio)) {
            $errores[] = 'El socio tiene préstamos vencidos sin devolver';
        }

        // 4. Verificar que el ejemplar esté disponible
        if (!$this->ejemplarEstaDisponible($id_ejemplar)) {
            $errores[] = 'El ejemplar no está disponible (prestado o reservado)';
        }

        // 5. Verificar que no tenga ya ese ejemplar prestado
        if ($this->socioTieneEjemplarPrestado($id_socio, $id_ejemplar)) {
            $errores[] = 'El socio ya tiene este ejemplar prestado';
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
    public function tienePrestamosVencidos($id_socio)
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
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
     * Verificar si ejemplar está disponible
     */
    private function ejemplarEstaDisponible($id_ejemplar)
    {
        $query = "SELECT estado FROM ejemplares WHERE id_ejemplar = :id AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_ejemplar);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && $row['estado'] == 'disponible';
    }

    /**
     * Verificar si socio ya tiene ese ejemplar prestado
     */
    private function socioTieneEjemplarPrestado($id_socio, $id_ejemplar)
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE id_socio = :id_socio 
                  AND id_ejemplar = :id_ejemplar 
                  AND estado = 'activo'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->bindParam(':id_ejemplar', $id_ejemplar);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    /**
     * Verificar si préstamo puede ser renovado
     */
    public function puedeRenovar($id_prestamo)
    {
        $prestamo = $this->obtenerPorId($id_prestamo);

        if (!$prestamo) {
            return ['puede' => false, 'motivo' => 'Préstamo no encontrado'];
        }

        // Ya fue renovado
        if ($prestamo['renovado'] == 1) {
            return ['puede' => false, 'motivo' => 'Este préstamo ya fue renovado anteriormente'];
        }

        // Está vencido
        $fecha_vencimiento = new DateTime($prestamo['fecha_vencimiento']);
        if (estaVencido($fecha_vencimiento)) {
            return ['puede' => false, 'motivo' => 'El préstamo está vencido, no se puede renovar'];
        }

        // No está activo
        if ($prestamo['estado'] != 'activo') {
            return ['puede' => false, 'motivo' => 'El préstamo no está activo'];
        }

        return ['puede' => true, 'motivo' => ''];
    }

    // ====================================
    // OPERACIONES
    // ====================================

    public function crear($datos)
    {
        try {
            $this->conn->beginTransaction();

            // Calcular fecha de vencimiento (7 días hábiles)
            $fecha_retiro = new DateTime($datos['fecha_retiro']);
            $fecha_vencimiento = calcularFechaVencimiento($fecha_retiro);

            $query = "INSERT INTO " . $this->table_name . " 
                  (id_socio, id_ejemplar, tipo, fecha_retiro, fecha_vencimiento, id_reserva) 
                  VALUES 
                  (:id_socio, :id_ejemplar, :tipo, :fecha_retiro, :fecha_vencimiento, :id_reserva)";

            $stmt = $this->conn->prepare($query);

            $stmt->bindParam(':id_socio', $datos['id_socio']);
            $stmt->bindParam(':id_ejemplar', $datos['id_ejemplar']);
            $stmt->bindParam(':tipo', $datos['tipo']);
            $stmt->bindValue(':fecha_retiro', $fecha_retiro->format('Y-m-d H:i:s'));
            $stmt->bindValue(':fecha_vencimiento', $fecha_vencimiento->format('Y-m-d H:i:s'));
            $id_reserva = isset($datos['id_reserva']) ? $datos['id_reserva'] : null;
            $stmt->bindParam(':id_reserva', $id_reserva);

            $stmt->execute();
            $id_prestamo = $this->conn->lastInsertId();

            // Cambiar estado del ejemplar a 'prestado' o 'en_sala'
            $nuevo_estado = $datos['tipo'] == 'sala' ? 'en_sala' : 'prestado';
            $this->cambiarEstadoEjemplar($datos['id_ejemplar'], $nuevo_estado);

            $this->conn->commit();
            return $id_prestamo;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Devolver préstamo
     * CORREGIDO: Usa transacción para garantizar integridad
     */
    public function devolver($id_prestamo, $observacion = '')
    {
        try {
            $this->conn->beginTransaction();

            $prestamo = $this->obtenerPorId($id_prestamo);

            if (!$prestamo) {
                $this->conn->rollBack();
                return false;
            }

            $fecha_devolucion = new DateTime();
            $fecha_vencimiento = new DateTime($prestamo['fecha_vencimiento']);

            // Verificar si está vencido
            $vencido = estaVencido($fecha_vencimiento, $fecha_devolucion);

            // Si está vencido, sancionar al socio
            if ($vencido) {
                $this->sancionarSocio($prestamo['id_socio']);
            }

            // Actualizar préstamo
            $query = "UPDATE " . $this->table_name . " 
                  SET fecha_devolucion = :fecha_devolucion,
                      observacion_devolucion = :observacion,
                      estado = 'devuelto'
                  WHERE id_prestamo = :id";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':fecha_devolucion', $fecha_devolucion->format('Y-m-d H:i:s'));
            $stmt->bindParam(':observacion', $observacion);
            $stmt->bindParam(':id', $id_prestamo);
            $stmt->execute();

            // Cambiar estado del ejemplar a 'disponible'
            $this->cambiarEstadoEjemplar($prestamo['id_ejemplar'], 'disponible');

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Renovar préstamo
     * CORREGIDO: Usa transacción por consistencia
     */
    /**
     * Renovar préstamo
     * Extiende el préstamo por 7 días hábiles desde HOY
     */
    public function renovar($id_prestamo)
    {
        try {
            $this->conn->beginTransaction();

            // Verificar que el préstamo existe y puede renovarse
            $prestamo = $this->obtenerPorId($id_prestamo);

            if (!$prestamo) {
                $this->conn->rollBack();
                return false;
            }

            // Verificar que no esté ya renovado
            if ($prestamo['renovado'] == 1) {
                $this->conn->rollBack();
                return false;
            }

            // Calcular nueva fecha de vencimiento (7 días hábiles desde HOY)
            $fecha_actual = new DateTime();

            // Asegurarse de que fecha_helper.php está incluido
            if (!function_exists('calcularFechaVencimiento')) {
                require_once __DIR__ . '/../utils/fecha_helper.php';
            }

            $nueva_fecha_vencimiento = calcularFechaVencimiento($fecha_actual);

            // Debug temporal
            error_log("=== RENOVAR PRÉSTAMO ===");
            error_log("ID: " . $id_prestamo);
            error_log("Fecha actual: " . $fecha_actual->format('Y-m-d H:i:s'));
            error_log("Nueva fecha vencimiento calculada: " . $nueva_fecha_vencimiento->format('Y-m-d H:i:s'));

            // Actualizar en la base de datos
            $query = "UPDATE prestamos 
                  SET fecha_vencimiento = :nueva_fecha,
                      renovado = 1
                  WHERE id_prestamo = :id 
                  AND estado = 'activo'";

            $stmt = $this->conn->prepare($query);
            $nueva_fecha_str = $nueva_fecha_vencimiento->format('Y-m-d H:i:s');
            $stmt->bindValue(':nueva_fecha', $nueva_fecha_str, PDO::PARAM_STR);
            $stmt->bindValue(':id', $id_prestamo, PDO::PARAM_INT);

            $resultado = $stmt->execute();
            $filas_afectadas = $stmt->rowCount();

            error_log("Filas afectadas: " . $filas_afectadas);
            error_log("Resultado execute: " . ($resultado ? 'true' : 'false'));

            // Verificar que se actualizó correctamente
            if ($filas_afectadas === 0) {
                error_log("ERROR: No se actualizó ninguna fila");
                $this->conn->rollBack();
                return false;
            }

            // Verificar la actualización
            $query_verif = "SELECT fecha_vencimiento, renovado FROM prestamos WHERE id_prestamo = :id";
            $stmt_verif = $this->conn->prepare($query_verif);
            $stmt_verif->bindValue(':id', $id_prestamo, PDO::PARAM_INT);
            $stmt_verif->execute();
            $resultado_verif = $stmt_verif->fetch(PDO::FETCH_ASSOC);

            error_log("Verificación - Fecha en BD: " . $resultado_verif['fecha_vencimiento']);
            error_log("Verificación - Renovado: " . $resultado_verif['renovado']);
            error_log("========================");

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("EXCEPCIÓN al renovar préstamo: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Sancionar socio
     */
    private function sancionarSocio($id_socio)
    {
        $query = "UPDATE socios SET sancionado = 1 WHERE id_socio = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_socio);
        return $stmt->execute();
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

    /**
     * Obtener préstamos que vencen en una fecha
     */
    public function obtenerPorFechaVencimiento($fecha)
    {
        $query = "SELECT p.*, 
                         s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                         e.codigo_ejemplar,
                         l.titulo, l.autor
                  FROM " . $this->table_name . " p
                  INNER JOIN socios s ON p.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE p.estado = 'activo'
                  AND DATE(p.fecha_vencimiento) = :fecha
                  ORDER BY p.fecha_vencimiento";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':fecha', $fecha);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener préstamos vencidos
     */
    public function obtenerVencidos()
    {
        $query = "SELECT p.*, 
                         s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                         e.codigo_ejemplar,
                         l.titulo, l.autor
                  FROM " . $this->table_name . " p
                  INNER JOIN socios s ON p.id_socio = s.id_socio
                  INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE p.estado = 'activo'
                  AND p.fecha_vencimiento < NOW()
                  ORDER BY p.fecha_vencimiento";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
