<?php
session_start();
header("Content-Type: text/html; charset=utf-8");

// Incluir configuración y modelos
include_once '../src/config/database.php';
include_once '../src/models/Libro.php';

// Inicializar base de datos
$database = new Database();
$db = $database->getConnection();

// Verificar conexión
if(!$db) {
    die("Error: No se pudo conectar a la base de datos.");
}

// Inicializar modelo
$libro = new Libro($db);

// Determinar acción
$accion = isset($_POST['accion']) ? $_POST['accion'] : '';

// Procesar formulario
if($_POST && $accion) {
    try {
        switch($accion) {
            case 'crear_libro':
                $libro->titulo = $_POST['titulo'];
                $libro->autor = $_POST['autor'];
                $libro->isbn = $_POST['isbn'] ?? '';
                $libro->editorial = $_POST['editorial'] ?? '';
                $libro->anio_publicacion = $_POST['anio_publicacion'] ?? null;
                $libro->categoria = $_POST['categoria'] ?? '';
                $libro->estado = $_POST['estado'];

                // Validar ISBN si se proporciona
                if(!empty($libro->isbn) && !$libro->isbnExiste()) {
                    // Validar formato ISBN
                    $isbnLimpio = preg_replace('/[^0-9X]/', '', strtoupper($libro->isbn));
                    if(!validarISBN($isbnLimpio)) {
                        throw new Exception("El ISBN proporcionado no es válido.");
                    }
                }

                if($libro->crear()) {
                    $_SESSION['mensaje'] = "✓ Libro creado exitosamente.";
                    $_SESSION['tipoMensaje'] = 'success';
                } else {
                    throw new Exception("Error al crear el libro.");
                }
                break;

            case 'editar_libro':
                $libro->id = $_POST['id'];
                $libro->titulo = $_POST['titulo'];
                $libro->autor = $_POST['autor'];
                $libro->isbn = $_POST['isbn'] ?? '';
                $libro->editorial = $_POST['editorial'] ?? '';
                $libro->anio_publicacion = $_POST['anio_publicacion'] ?? null;
                $libro->categoria = $_POST['categoria'] ?? '';
                $libro->estado = $_POST['estado'];

                // Validar ISBN si se proporciona y no pertenece al mismo libro
                if(!empty($libro->isbn) && $libro->isbnExiste()) {
                    // Validar formato ISBN
                    $isbnLimpio = preg_replace('/[^0-9X]/', '', strtoupper($libro->isbn));
                    if(!validarISBN($isbnLimpio)) {
                        throw new Exception("El ISBN proporcionado no es válido.");
                    }
                }

                if($libro->actualizar()) {
                    $_SESSION['mensaje'] = "✓ Libro actualizado exitosamente.";
                    $_SESSION['tipoMensaje'] = 'success';
                } else {
                    throw new Exception("Error al actualizar el libro.");
                }
                break;

            default:
                throw new Exception("Acción no válida.");
        }

        // Redireccionar a la lista de libros
        header("Location: index.php?accion=libros");
        exit;

    } catch(Exception $e) {
        $_SESSION['mensaje'] = "✗ Error: " . $e->getMessage();
        $_SESSION['tipoMensaje'] = 'error';

        // Redireccionar de vuelta al formulario
        $redirect = $accion == 'crear_libro' ? 'crear_libro' : 'editar_libro';
        if(isset($_POST['id'])) {
            $redirect .= '&id=' . $_POST['id'];
        }
        header("Location: index.php?accion=" . $redirect);
        exit;
    }
} else {
    // Si no hay POST, redireccionar al inicio
    header("Location: index.php");
    exit;
}

// Función para validar ISBN
function validarISBN($isbn) {
    $isbn = strtoupper($isbn);

    if(strlen($isbn) == 10) {
        // ISBN-10
        $sum = 0;
        for($i = 0; $i < 9; $i++) {
            $sum += intval($isbn[$i]) * (10 - $i);
        }
        $checksum = $isbn[9] == 'X' ? 10 : intval($isbn[9]);
        return ($sum + $checksum) % 11 == 0;
    } elseif(strlen($isbn) == 13) {
        // ISBN-13
        $sum = 0;
        for($i = 0; $i < 12; $i++) {
            $sum += intval($isbn[$i]) * ($i % 2 == 0 ? 1 : 3);
        }
        $checksum = (10 - ($sum % 10)) % 10;
        return $checksum == intval($isbn[12]);
    }

    return false;
}
?>
