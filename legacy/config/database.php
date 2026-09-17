<?php

date_default_timezone_set('America/Argentina/Buenos_Aires');

class Database
{
    private $host = "localhost";
    private $db_name = "biblioteca_final";
    private $username = "root";
    private $password = ""; // En XAMPP suele ser vacío
    public $conn;

    public function getConnection()
    {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            // Esto sirve para que los acentos y eñes se vean bien
            $this->conn->exec("set names utf8");
            // Configura PDO para que avise si hay errores de SQL
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $exception) {
            echo "Error de conexión: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
