<?php
// models/Usuario.php

class Usuario
{
    private $conn;
    private $table_name = "usuarios";

    public $id_usuario;
    public $nombre_usuario;
    public $password_hash;
    public $rol;
    public $id_socio;
    public $activo;
    public $fecha_creacion;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Listar todos los usuarios con información de socio si aplica
     */
    public function listar($filtro = '')
    {
        $query = "SELECT u.*, 
                         s.apellido, s.nombres, s.dni,
                         CASE 
                            WHEN u.rol = 'socio' AND s.id_socio IS NOT NULL 
                            THEN CONCAT(s.apellido, ', ', s.nombres)
                            ELSE NULL
                         END as nombre_completo_socio
                  FROM " . $this->table_name . " u
                  LEFT JOIN socios s ON u.id_socio = s.id_socio
                  WHERE 1=1";

        if (!empty($filtro)) {
            $query .= " AND (u.nombre_usuario LIKE :filtro 
                        OR s.apellido LIKE :filtro 
                        OR s.nombres LIKE :filtro
                        OR s.dni LIKE :filtro)";
        }

        $query .= " ORDER BY 
                    CASE u.rol 
                        WHEN 'administrador' THEN 1 
                        WHEN 'operador' THEN 2 
                        WHEN 'socio' THEN 3 
                    END,
                    u.nombre_usuario ASC";

        $stmt = $this->conn->prepare($query);

        if (!empty($filtro)) {
            $filtro_param = "%{$filtro}%";
            $stmt->bindParam(":filtro", $filtro_param);
        }

        $stmt->execute();
        return $stmt;
    }

    /**
     * Obtener un usuario por ID
     */
    public function obtenerPorId($id)
    {
        $query = "SELECT u.*, 
                         s.apellido, s.nombres, s.dni, s.correo, s.telefono
                  FROM " . $this->table_name . " u
                  LEFT JOIN socios s ON u.id_socio = s.id_socio
                  WHERE u.id_usuario = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Verificar si un nombre de usuario ya existe
     */
    public function existeNombreUsuario($nombre_usuario, $excluir_id = null)
    {
        $query = "SELECT id_usuario FROM " . $this->table_name . " 
                  WHERE nombre_usuario = :nombre_usuario";

        if ($excluir_id) {
            $query .= " AND id_usuario != :excluir_id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":nombre_usuario", $nombre_usuario);

        if ($excluir_id) {
            $stmt->bindParam(":excluir_id", $excluir_id);
        }

        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Verificar si un socio ya tiene usuario asignado
     */
    public function socioTieneUsuario($id_socio, $excluir_id = null)
    {
        $query = "SELECT id_usuario FROM " . $this->table_name . " 
                  WHERE id_socio = :id_socio";

        if ($excluir_id) {
            $query .= " AND id_usuario != :excluir_id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id_socio", $id_socio);

        if ($excluir_id) {
            $stmt->bindParam(":excluir_id", $excluir_id);
        }

        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Crear un nuevo usuario
     */
    public function crear()
    {
        $query = "INSERT INTO " . $this->table_name . "
                  (nombre_usuario, password_hash, rol, id_socio, activo)
                  VALUES (:nombre_usuario, :password_hash, :rol, :id_socio, 1)";

        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->nombre_usuario = htmlspecialchars(strip_tags($this->nombre_usuario));
        $this->rol = htmlspecialchars(strip_tags($this->rol));

        // Hashear contraseña
        $password_hashed = password_hash($this->password_hash, PASSWORD_DEFAULT);

        // Bind
        $stmt->bindParam(":nombre_usuario", $this->nombre_usuario);
        $stmt->bindParam(":password_hash", $password_hashed);
        $stmt->bindParam(":rol", $this->rol);
        $stmt->bindParam(":id_socio", $this->id_socio);

        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    /**
     * Actualizar un usuario
     */
    public function actualizar()
    {
        $query = "UPDATE " . $this->table_name . "
                  SET nombre_usuario = :nombre_usuario,
                      rol = :rol,
                      id_socio = :id_socio
                  WHERE id_usuario = :id_usuario";

        $stmt = $this->conn->prepare($query);

        // Limpiar datos
        $this->nombre_usuario = htmlspecialchars(strip_tags($this->nombre_usuario));
        $this->rol = htmlspecialchars(strip_tags($this->rol));
        $this->id_usuario = htmlspecialchars(strip_tags($this->id_usuario));

        // Bind
        $stmt->bindParam(":nombre_usuario", $this->nombre_usuario);
        $stmt->bindParam(":rol", $this->rol);
        $stmt->bindParam(":id_socio", $this->id_socio);
        $stmt->bindParam(":id_usuario", $this->id_usuario);

        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    /**
     * Cambiar contraseña de un usuario
     */
    public function cambiarPassword($id_usuario, $nueva_password)
    {
        $query = "UPDATE " . $this->table_name . "
                  SET password_hash = :password_hash
                  WHERE id_usuario = :id_usuario";

        $stmt = $this->conn->prepare($query);

        $password_hashed = password_hash($nueva_password, PASSWORD_DEFAULT);

        $stmt->bindParam(":password_hash", $password_hashed);
        $stmt->bindParam(":id_usuario", $id_usuario);

        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    /**
     * Dar de baja (lógica) un usuario
     */
    public function darDeBaja($id_usuario)
    {
        $query = "UPDATE " . $this->table_name . "
                  SET activo = 0
                  WHERE id_usuario = :id_usuario";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id_usuario", $id_usuario);

        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    /**
     * Reactivar un usuario
     */
    public function reactivar($id_usuario)
    {
        $query = "UPDATE " . $this->table_name . "
                  SET activo = 1
                  WHERE id_usuario = :id_usuario";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id_usuario", $id_usuario);

        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    /**
     * Obtener todos los socios que NO tienen usuario asignado
     */
    public function obtenerSociosSinUsuario()
    {
        $query = "SELECT s.id_socio, s.dni, s.apellido, s.nombres, s.correo
                  FROM socios s
                  WHERE s.activo = 1 
                  AND s.id_socio NOT IN (
                      SELECT id_socio FROM usuarios WHERE id_socio IS NOT NULL
                  )
                  ORDER BY s.apellido, s.nombres";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    /**
     * Contar usuarios por rol
     */
    public function contarPorRol($rol)
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " 
                  WHERE rol = :rol AND activo = 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":rol", $rol);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
