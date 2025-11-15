<?php
class Database {
    private $host = "localhost";
    private $db_name = "biblioteca_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                $this->username, 
                $this->password
            );
            
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Conexión exitosa - mensaje en consola JavaScript
            echo "<script>
                console.log('✅ Conexión a MySQL establecida exitosamente');
                console.log('📊 Base de datos: " . $this->db_name . "');
                console.log('🌐 Host: " . $this->host . "');
            </script>";
            
        } catch(PDOException $exception) {
            echo "<script>console.error('❌ Error de conexión: " . $exception->getMessage() . "');</script>";
            echo "<div class='alert alert-danger'>Error de conexión a la base de datos: " . $exception->getMessage() . "</div>";
        }

        return $this->conn;
    }
}
?>
