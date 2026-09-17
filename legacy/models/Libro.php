<?php
class Libro
{
    private $conn;
    private $table_name = "libros";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Listar todos los libros activos
    public function listar($filtro = '')
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE activo = 1";

        if (!empty($filtro)) {
            $query .= " AND (isbn LIKE :filtro OR titulo LIKE :filtro OR autor LIKE :filtro)";
        }

        $query .= " ORDER BY titulo";

        $stmt = $this->conn->prepare($query);

        if (!empty($filtro)) {
            $filtro_param = "%{$filtro}%";
            $stmt->bindParam(':filtro', $filtro_param);
        }

        $stmt->execute();
        return $stmt;
    }

    // Obtener un libro por ID
    public function obtenerPorId($id)
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id_libro = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Obtener un libro por ISBN
    public function obtenerPorIsbn($isbn)
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE isbn = :isbn";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':isbn', $isbn);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Verificar si ISBN ya existe
    public function isbnExiste($isbn, $id_excluir = null)
    {
        $query = "SELECT id_libro FROM " . $this->table_name . " WHERE isbn = :isbn";

        if ($id_excluir) {
            $query .= " AND id_libro != :id_excluir";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':isbn', $isbn);

        if ($id_excluir) {
            $stmt->bindParam(':id_excluir', $id_excluir);
        }

        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // Crear nuevo libro
    public function crear($datos)
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  (titulo, isbn, autor, edicion, editorial, disciplina, cantidad_ejemplares) 
                  VALUES 
                  (:titulo, :isbn, :autor, :edicion, :editorial, :disciplina, :cantidad)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':titulo', $datos['titulo']);
        $stmt->bindParam(':isbn', $datos['isbn']);
        $stmt->bindParam(':autor', $datos['autor']);
        $stmt->bindParam(':edicion', $datos['edicion']);
        $stmt->bindParam(':editorial', $datos['editorial']);
        $stmt->bindParam(':disciplina', $datos['disciplina']);
        $stmt->bindParam(':cantidad', $datos['cantidad_ejemplares']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Actualizar libro
    public function actualizar($id, $datos)
    {
        $query = "UPDATE " . $this->table_name . " 
                  SET titulo = :titulo, isbn = :isbn, autor = :autor, 
                      edicion = :edicion, editorial = :editorial, disciplina = :disciplina,
                      cantidad_ejemplares = :cantidad
                  WHERE id_libro = :id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':titulo', $datos['titulo']);
        $stmt->bindParam(':isbn', $datos['isbn']);
        $stmt->bindParam(':autor', $datos['autor']);
        $stmt->bindParam(':edicion', $datos['edicion']);
        $stmt->bindParam(':editorial', $datos['editorial']);
        $stmt->bindParam(':disciplina', $datos['disciplina']);
        $stmt->bindParam(':cantidad', $datos['cantidad_ejemplares']);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    // Incrementar cantidad de ejemplares (cuando el ISBN ya existe)
    public function incrementarEjemplares($isbn, $cantidad)
    {
        $query = "UPDATE " . $this->table_name . " 
                  SET cantidad_ejemplares = cantidad_ejemplares + :cantidad 
                  WHERE isbn = :isbn";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':isbn', $isbn);
        $stmt->bindParam(':cantidad', $cantidad);

        return $stmt->execute();
    }

    // Verificar si tiene ejemplares prestados o reservados
    public function tieneEjemplaresPrestadosOReservados($id)
    {
        $query = "SELECT COUNT(*) as total 
                  FROM ejemplares e
                  WHERE e.id_libro = :id 
                  AND e.estado IN ('prestado', 'reservado')";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    // Baja lógica
    public function darDeBaja($id)
    {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id_libro = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Registrar auditoría de baja
    public function registrarAuditoriaBaja($id_libro, $id_usuario, $motivo)
    {
        $query = "INSERT INTO auditoria_bajas (tabla_afectada, id_registro, id_usuario, motivo) 
                  VALUES ('libros', :id_libro, :id_usuario, :motivo)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_libro', $id_libro);
        $stmt->bindParam(':id_usuario', $id_usuario);
        $stmt->bindParam(':motivo', $motivo);
        return $stmt->execute();
    }

    // Obtener cantidad de ejemplares disponibles
    public function obtenerEjemplaresDisponibles($id_libro)
    {
        $query = "SELECT COUNT(*) as total 
                  FROM ejemplares 
                  WHERE id_libro = :id 
                  AND estado = 'disponible' 
                  AND activo = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_libro);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
