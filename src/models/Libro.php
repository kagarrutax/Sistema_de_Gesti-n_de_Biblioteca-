<?php
class Libro {
    private $conn;
    private $table_name = "libros";

    public $id;
    public $titulo;
    public $autor;
    public $isbn;
    public $editorial;
    public $anio_publicacion;
    public $categoria;
    public $estado;
    public $fecha_registro;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Crear libro
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET titulo=:titulo, autor=:autor, isbn=:isbn, editorial=:editorial,
                      anio_publicacion=:anio_publicacion, categoria=:categoria, estado=:estado,
                      fecha_registro=:fecha_registro";

        $stmt = $this->conn->prepare($query);

        // Sanitizar
        $this->titulo = htmlspecialchars(strip_tags($this->titulo));
        $this->autor = htmlspecialchars(strip_tags($this->autor));
        $this->isbn = htmlspecialchars(strip_tags($this->isbn));
        $this->editorial = htmlspecialchars(strip_tags($this->editorial));
        $this->categoria = htmlspecialchars(strip_tags($this->categoria));
        $this->estado = htmlspecialchars(strip_tags($this->estado));
        $this->fecha_registro = date('Y-m-d H:i:s');

        // Bind values
        $stmt->bindParam(":titulo", $this->titulo);
        $stmt->bindParam(":autor", $this->autor);
        $stmt->bindParam(":isbn", $this->isbn);
        $stmt->bindParam(":editorial", $this->editorial);
        $stmt->bindParam(":anio_publicacion", $this->anio_publicacion);
        $stmt->bindParam(":categoria", $this->categoria);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":fecha_registro", $this->fecha_registro);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    // Leer libros
    public function leer($search = "", $categoria = "", $estado = "") {
        $query = "SELECT * FROM " . $this->table_name . " WHERE 1=1";

        if(!empty($search)) {
            $query .= " AND (titulo LIKE :search OR autor LIKE :search OR isbn LIKE :search)";
        }
        if(!empty($categoria)) {
            $query .= " AND categoria = :categoria";
        }
        if(!empty($estado)) {
            $query .= " AND estado = :estado";
        }

        $query .= " ORDER BY titulo ASC";

        $stmt = $this->conn->prepare($query);

        if(!empty($search)) {
            $searchParam = "%{$search}%";
            $stmt->bindParam(":search", $searchParam);
        }
        if(!empty($categoria)) {
            $stmt->bindParam(":categoria", $categoria);
        }
        if(!empty($estado)) {
            $stmt->bindParam(":estado", $estado);
        }

        $stmt->execute();
        return $stmt;
    }

    // Leer libros disponibles
    public function leerDisponibles() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE estado = 'disponible' ORDER BY titulo ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Buscar por ID
    public function buscarPorId() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if($row) {
            $this->titulo = $row['titulo'];
            $this->autor = $row['autor'];
            $this->isbn = $row['isbn'];
            $this->editorial = $row['editorial'];
            $this->anio_publicacion = $row['anio_publicacion'];
            $this->categoria = $row['categoria'];
            $this->estado = $row['estado'];
            $this->fecha_registro = $row['fecha_registro'];
            return true;
        }
        return false;
    }

    // Actualizar libro
    public function actualizar() {
        $query = "UPDATE " . $this->table_name . "
                  SET titulo=:titulo, autor=:autor, isbn=:isbn, editorial=:editorial,
                      anio_publicacion=:anio_publicacion, categoria=:categoria, estado=:estado
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        // Sanitizar
        $this->titulo = htmlspecialchars(strip_tags($this->titulo));
        $this->autor = htmlspecialchars(strip_tags($this->autor));
        $this->isbn = htmlspecialchars(strip_tags($this->isbn));
        $this->editorial = htmlspecialchars(strip_tags($this->editorial));
        $this->categoria = htmlspecialchars(strip_tags($this->categoria));
        $this->estado = htmlspecialchars(strip_tags($this->estado));

        // Bind values
        $stmt->bindParam(":titulo", $this->titulo);
        $stmt->bindParam(":autor", $this->autor);
        $stmt->bindParam(":isbn", $this->isbn);
        $stmt->bindParam(":editorial", $this->editorial);
        $stmt->bindParam(":anio_publicacion", $this->anio_publicacion);
        $stmt->bindParam(":categoria", $this->categoria);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":id", $this->id);

        return $stmt->execute();
    }

    // Eliminar libro
    public function eliminar() {
        // Verificar si tiene préstamos asociados
        $query = "SELECT COUNT(*) as total FROM prestamos WHERE libro_id = ? AND estado != 'devuelto'";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row['total'] > 0) {
            return false; // No se puede eliminar si tiene préstamos activos
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        return $stmt->execute();
    }

    // Verificar si el ISBN ya existe
    public function isbnExiste() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE isbn = ? AND id != ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->isbn);
        $stmt->bindParam(2, $this->id);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Cambiar estado del libro
    public function cambiarEstado($nuevoEstado) {
        $query = "UPDATE " . $this->table_name . " SET estado = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $nuevoEstado);
        $stmt->bindParam(2, $this->id);

        return $stmt->execute();
    }

    // Obtener estadísticas
    public function obtenerEstadisticas() {
        $query = "SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN estado='disponible' THEN 1 ELSE 0 END) as disponibles,
                    SUM(CASE WHEN estado='prestado' THEN 1 ELSE 0 END) as prestados,
                    SUM(CASE WHEN estado='mantenimiento' THEN 1 ELSE 0 END) as mantenimiento
                  FROM " . $this->table_name;

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
