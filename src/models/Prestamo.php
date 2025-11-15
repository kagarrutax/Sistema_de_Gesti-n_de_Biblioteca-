<?php
class Prestamo {
    private $conn;
    private $table_name = "prestamos";

    public $id;
    public $libro_id;
    public $usuario_id;
    public $fecha_prestamo;
    public $fecha_devolucion_prevista;
    public $fecha_devolucion_real;
    public $estado;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear préstamo
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . "
                 SET libro_id=:libro_id, usuario_id=:usuario_id,
                     fecha_prestamo=:fecha_prestamo,
                     fecha_devolucion_prevista=:fecha_devolucion_prevista,
                     estado=:estado";

        $stmt = $this->conn->prepare($query);

        // Vincular parámetros
        $stmt->bindParam(":libro_id", $this->libro_id);
        $stmt->bindParam(":usuario_id", $this->usuario_id);
        $stmt->bindParam(":fecha_prestamo", $this->fecha_prestamo);
        $stmt->bindParam(":fecha_devolucion_prevista", $this->fecha_devolucion_prevista);
        $stmt->bindParam(":estado", $this->estado);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Leer todos los préstamos con información de libros y usuarios
    public function leer() {
        $query = "SELECT p.*, l.titulo as libro_titulo, l.autor as libro_autor,
                         u.nombre as usuario_nombre, u.email as usuario_email
                 FROM " . $this->table_name . " p
                 LEFT JOIN libros l ON p.libro_id = l.id
                 LEFT JOIN usuarios u ON p.usuario_id = u.id
                 ORDER BY p.fecha_prestamo DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Leer préstamos activos
    public function leerActivos() {
        $query = "SELECT p.*, l.titulo as libro_titulo, l.autor as libro_autor,
                         u.nombre as usuario_nombre, u.email as usuario_email
                 FROM " . $this->table_name . " p
                 LEFT JOIN libros l ON p.libro_id = l.id
                 LEFT JOIN usuarios u ON p.usuario_id = u.id
                 WHERE p.estado = 'activo'
                 ORDER BY p.fecha_devolucion_prevista ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Leer préstamos vencidos
    public function leerVencidos() {
        $query = "SELECT p.*, l.titulo as libro_titulo, l.autor as libro_autor,
                         u.nombre as usuario_nombre, u.email as usuario_email
                 FROM " . $this->table_name . " p
                 LEFT JOIN libros l ON p.libro_id = l.id
                 LEFT JOIN usuarios u ON p.usuario_id = u.id
                 WHERE p.estado = 'vencido'
                 ORDER BY p.fecha_devolucion_prevista ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Actualizar préstamo
    public function actualizar() {
        $query = "UPDATE " . $this->table_name . "
                 SET libro_id=:libro_id, usuario_id=:usuario_id,
                     fecha_prestamo=:fecha_prestamo,
                     fecha_devolucion_prevista=:fecha_devolucion_prevista,
                     fecha_devolucion_real=:fecha_devolucion_real,
                     estado=:estado
                 WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Vincular parámetros
        $stmt->bindParam(":libro_id", $this->libro_id);
        $stmt->bindParam(":usuario_id", $this->usuario_id);
        $stmt->bindParam(":fecha_prestamo", $this->fecha_prestamo);
        $stmt->bindParam(":fecha_devolucion_prevista", $this->fecha_devolucion_prevista);
        $stmt->bindParam(":fecha_devolucion_real", $this->fecha_devolucion_real);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Registrar devolución
    public function devolver() {
        $query = "UPDATE " . $this->table_name . "
                 SET fecha_devolucion_real=:fecha_devolucion_real,
                     estado='devuelto'
                 WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->fecha_devolucion_real = date('Y-m-d');
        $stmt->bindParam(":fecha_devolucion_real", $this->fecha_devolucion_real);
        $stmt->bindParam(":id", $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Eliminar préstamo
    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Buscar préstamo por ID
    public function buscarPorId() {
        $query = "SELECT p.*, l.titulo as libro_titulo, l.autor as libro_autor,
                         u.nombre as usuario_nombre, u.email as usuario_email
                 FROM " . $this->table_name . " p
                 LEFT JOIN libros l ON p.libro_id = l.id
                 LEFT JOIN usuarios u ON p.usuario_id = u.id
                 WHERE p.id = ? LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->libro_id = $row['libro_id'];
            $this->usuario_id = $row['usuario_id'];
            $this->fecha_prestamo = $row['fecha_prestamo'];
            $this->fecha_devolucion_prevista = $row['fecha_devolucion_prevista'];
            $this->fecha_devolucion_real = $row['fecha_devolucion_real'];
            $this->estado = $row['estado'];
            return true;
        }
        return false;
    }

    // Verificar préstamos vencidos
    public function verificarVencidos() {
        $query = "UPDATE " . $this->table_name . "
                 SET estado = 'vencido'
                 WHERE estado = 'activo'
                 AND fecha_devolucion_prevista < CURDATE()";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->rowCount();
    }

    // Contar préstamos por estado
    public function contarPorEstado() {
        $query = "SELECT estado, COUNT(*) as total FROM " . $this->table_name . "
                 GROUP BY estado";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Verificar si un libro está prestado actualmente
    public function libroEstaPrestado($libro_id) {
        $query = "SELECT id FROM " . $this->table_name . "
                 WHERE libro_id = :libro_id AND estado = 'activo' LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":libro_id", $libro_id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    // Verificar si un usuario tiene préstamos activos
    public function usuarioTienePrestamosActivos($usuario_id) {
        $query = "SELECT id FROM " . $this->table_name . "
                 WHERE usuario_id = :usuario_id AND estado = 'activo' LIMIT 0,1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":usuario_id", $usuario_id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    // Verificar si el libro está disponible
    public function libroEstaDisponible($libro_id) {
        $query = "SELECT estado FROM libros WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $libro_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && $row['estado'] == 'disponible';
    }

    // Verificar si el usuario puede hacer préstamos
    public function usuarioPuedePrestar($usuario_id) {
        $query = "SELECT estado FROM usuarios WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $usuario_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && $row['estado'] == 'activo';
    }

    // Verificar si el usuario tiene préstamos vencidos
    public function usuarioTienePrestamosVencidos($usuario_id) {
        $query = "SELECT COUNT(*) as total FROM prestamos
                  WHERE usuario_id = ? AND estado = 'activo'
                  AND fecha_devolucion_prevista < CURDATE()";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $usuario_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }

    // Verificar si el usuario ya tiene este libro prestado
    public function usuarioTieneLibroPrestado($usuario_id, $libro_id) {
        $query = "SELECT COUNT(*) as total FROM prestamos
                  WHERE usuario_id = ? AND libro_id = ? AND estado = 'activo'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $usuario_id);
        $stmt->bindParam(2, $libro_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] > 0;
    }
}
?>
