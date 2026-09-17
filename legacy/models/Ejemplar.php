<?php
class Ejemplar
{
    private $conn;
    private $table_name = "ejemplares";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Listar ejemplares de un libro específico
    public function listarPorLibro($id_libro)
    {
        $query = "SELECT e.*, l.titulo, l.autor 
                  FROM " . $this->table_name . " e
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE e.id_libro = :id_libro AND e.activo = 1
                  ORDER BY e.codigo_ejemplar";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_libro', $id_libro);
        $stmt->execute();
        return $stmt;
    }

    // Listar todos los ejemplares activos
    public function listar()
    {
        $query = "SELECT e.*, l.titulo, l.autor 
                  FROM " . $this->table_name . " e
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE e.activo = 1
                  ORDER BY l.titulo, e.codigo_ejemplar";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Obtener un ejemplar por ID
    public function obtenerPorId($id)
    {
        $query = "SELECT e.*, l.titulo, l.autor, l.isbn, l.editorial
                  FROM " . $this->table_name . " e
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE e.id_ejemplar = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Obtener un ejemplar por código
    public function obtenerPorCodigo($codigo)
    {
        $query = "SELECT e.*, l.titulo, l.autor 
                  FROM " . $this->table_name . " e
                  INNER JOIN libros l ON e.id_libro = l.id_libro
                  WHERE e.codigo_ejemplar = :codigo";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':codigo', $codigo);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Verificar si el código de ejemplar ya existe
    public function codigoExiste($codigo, $id_excluir = null)
    {
        $query = "SELECT id_ejemplar FROM " . $this->table_name . " WHERE codigo_ejemplar = :codigo";

        if ($id_excluir) {
            $query .= " AND id_ejemplar != :id_excluir";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':codigo', $codigo);

        if ($id_excluir) {
            $stmt->bindParam(':id_excluir', $id_excluir);
        }

        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // Crear nuevo ejemplar
    public function crear($datos)
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  (id_libro, codigo_ejemplar, observacion, estado) 
                  VALUES 
                  (:id_libro, :codigo, :observacion, 'disponible')";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':id_libro', $datos['id_libro']);
        $stmt->bindParam(':codigo', $datos['codigo_ejemplar']);
        $stmt->bindParam(':observacion', $datos['observacion']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Actualizar ejemplar (solo observación y estado)
    public function actualizar($id, $datos)
    {
        $query = "UPDATE " . $this->table_name . " 
                  SET observacion = :observacion";

        // Solo actualizar estado si se proporciona
        if (isset($datos['estado'])) {
            $query .= ", estado = :estado";
        }

        $query .= " WHERE id_ejemplar = :id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':observacion', $datos['observacion']);
        $stmt->bindParam(':id', $id);

        if (isset($datos['estado'])) {
            $stmt->bindParam(':estado', $datos['estado']);
        }

        return $stmt->execute();
    }

    // Cambiar estado del ejemplar
    public function cambiarEstado($id, $estado)
    {
        $query = "UPDATE " . $this->table_name . " 
                  SET estado = :estado 
                  WHERE id_ejemplar = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':estado', $estado);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    // Verificar si el ejemplar está prestado
    public function estaPrestado($id)
    {
        $query = "SELECT COUNT(*) as total 
                  FROM prestamos 
                  WHERE id_ejemplar = :id 
                  AND estado = 'activo'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    // Verificar si el ejemplar está reservado
    public function estaReservado($id)
    {
        $query = "SELECT COUNT(*) as total 
                  FROM reservas 
                  WHERE id_ejemplar = :id 
                  AND estado = 'pendiente'";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    // Baja lógica
    public function darDeBaja($id)
    {
        $query = "UPDATE " . $this->table_name . " 
                  SET activo = 0, estado = 'baja' 
                  WHERE id_ejemplar = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Registrar auditoría de baja
    public function registrarAuditoriaBaja($id_ejemplar, $id_usuario, $motivo)
    {
        $query = "INSERT INTO auditoria_bajas (tabla_afectada, id_registro, id_usuario, motivo) 
                  VALUES ('ejemplares', :id_ejemplar, :id_usuario, :motivo)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_ejemplar', $id_ejemplar);
        $stmt->bindParam(':id_usuario', $id_usuario);
        $stmt->bindParam(':motivo', $motivo);
        return $stmt->execute();
    }

    // Contar ejemplares por estado de un libro
    public function contarPorEstado($id_libro)
    {
        $query = "SELECT 
                    estado,
                    COUNT(*) as cantidad
                  FROM " . $this->table_name . "
                  WHERE id_libro = :id_libro AND activo = 1
                  GROUP BY estado";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_libro', $id_libro);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener ejemplares disponibles de un libro
    public function obtenerDisponibles($id_libro)
    {
        $query = "SELECT * FROM " . $this->table_name . " 
                  WHERE id_libro = :id_libro 
                  AND estado = 'disponible' 
                  AND activo = 1
                  ORDER BY codigo_ejemplar";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_libro', $id_libro);
        $stmt->execute();
        return $stmt;
    }

    // Actualizar cantidad de ejemplares en la tabla libros
    public function actualizarCantidadEnLibro($id_libro)
    {
        $query = "UPDATE libros 
                  SET cantidad_ejemplares = (
                      SELECT COUNT(*) 
                      FROM ejemplares 
                      WHERE id_libro = :id_libro 
                      AND activo = 1
                  )
                  WHERE id_libro = :id_libro";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_libro', $id_libro);
        return $stmt->execute();
    }
}
