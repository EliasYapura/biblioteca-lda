<?php
class Socio
{
    private $conn;
    private $table_name = "socios";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Listar todos los socios activos
    public function listar($filtro = '')
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE activo = 1";

        if (!empty($filtro)) {
            $query .= " AND (dni LIKE :filtro OR apellido LIKE :filtro OR nombres LIKE :filtro)";
        }

        $query .= " ORDER BY apellido, nombres";

        $stmt = $this->conn->prepare($query);

        if (!empty($filtro)) {
            $filtro_param = "%{$filtro}%";
            $stmt->bindParam(':filtro', $filtro_param);
        }

        $stmt->execute();
        return $stmt;
    }

    // Obtener un socio por ID
    public function obtenerPorId($id)
    {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id_socio = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Verificar si DNI ya existe
    public function dniExiste($dni, $id_excluir = null)
    {
        $query = "SELECT id_socio FROM " . $this->table_name . " WHERE dni = :dni";

        if ($id_excluir) {
            $query .= " AND id_socio != :id_excluir";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':dni', $dni);

        if ($id_excluir) {
            $stmt->bindParam(':id_excluir', $id_excluir);
        }

        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    // Crear nuevo socio
    public function crear($datos)
    {
        $query = "INSERT INTO " . $this->table_name . " 
                  (apellido, nombres, dni, domicilio, localidad, provincia, telefono, correo, 
                   tipo, carreras_o_materias, dni_frente_imagen, dni_dorso_imagen) 
                  VALUES 
                  (:apellido, :nombres, :dni, :domicilio, :localidad, :provincia, :telefono, :correo,
                   :tipo, :carreras_o_materias, :dni_frente, :dni_dorso)";

        $stmt = $this->conn->prepare($query);

        // Bind de parámetros
        $stmt->bindParam(':apellido', $datos['apellido']);
        $stmt->bindParam(':nombres', $datos['nombres']);
        $stmt->bindParam(':dni', $datos['dni']);
        $stmt->bindParam(':domicilio', $datos['domicilio']);
        $stmt->bindParam(':localidad', $datos['localidad']);
        $stmt->bindParam(':provincia', $datos['provincia']);
        $stmt->bindParam(':telefono', $datos['telefono']);
        $stmt->bindParam(':correo', $datos['correo']);
        $stmt->bindParam(':tipo', $datos['tipo']);
        $stmt->bindParam(':carreras_o_materias', $datos['carreras_o_materias']);
        $stmt->bindParam(':dni_frente', $datos['dni_frente_imagen']);
        $stmt->bindParam(':dni_dorso', $datos['dni_dorso_imagen']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // Actualizar socio
    public function actualizar($id, $datos)
    {
        $query = "UPDATE " . $this->table_name . " 
                  SET apellido = :apellido, nombres = :nombres, dni = :dni, 
                      domicilio = :domicilio, localidad = :localidad, provincia = :provincia,
                      telefono = :telefono, correo = :correo, tipo = :tipo,
                      carreras_o_materias = :carreras_o_materias";

        // Si hay nuevas imágenes, actualizarlas
        if (!empty($datos['dni_frente_imagen'])) {
            $query .= ", dni_frente_imagen = :dni_frente";
        }
        if (!empty($datos['dni_dorso_imagen'])) {
            $query .= ", dni_dorso_imagen = :dni_dorso";
        }

        $query .= " WHERE id_socio = :id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':apellido', $datos['apellido']);
        $stmt->bindParam(':nombres', $datos['nombres']);
        $stmt->bindParam(':dni', $datos['dni']);
        $stmt->bindParam(':domicilio', $datos['domicilio']);
        $stmt->bindParam(':localidad', $datos['localidad']);
        $stmt->bindParam(':provincia', $datos['provincia']);
        $stmt->bindParam(':telefono', $datos['telefono']);
        $stmt->bindParam(':correo', $datos['correo']);
        $stmt->bindParam(':tipo', $datos['tipo']);
        $stmt->bindParam(':carreras_o_materias', $datos['carreras_o_materias']);
        $stmt->bindParam(':id', $id);

        if (!empty($datos['dni_frente_imagen'])) {
            $stmt->bindParam(':dni_frente', $datos['dni_frente_imagen']);
        }
        if (!empty($datos['dni_dorso_imagen'])) {
            $stmt->bindParam(':dni_dorso', $datos['dni_dorso_imagen']);
        }

        return $stmt->execute();
    }

    // Verificar si tiene préstamos activos
    public function tienePrestamosActivos($id)
    {
        $query = "SELECT COUNT(*) as total FROM prestamos 
                  WHERE id_socio = :id AND estado = 'activo'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    // Baja lógica
    public function darDeBaja($id)
    {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id_socio = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    // Registrar auditoría de baja
    public function registrarAuditoriaBaja($id_socio, $id_usuario, $motivo)
    {
        $query = "INSERT INTO auditoria_bajas (tabla_afectada, id_registro, id_usuario, motivo) 
                  VALUES ('socios', :id_socio, :id_usuario, :motivo)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->bindParam(':id_usuario', $id_usuario);
        $stmt->bindParam(':motivo', $motivo);
        return $stmt->execute();
    }
}
