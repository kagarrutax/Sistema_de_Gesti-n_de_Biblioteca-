<?php
// Incluir archivos necesarios
require_once '../src/config/database.php';
require_once '../src/models/Usuario.php';
require_once '../src/models/Prestamo.php';

// Obtener conexión a la base de datos
$database = new Database();
$db = $database->getConnection();

// Crear instancias de los modelos
$usuario = new Usuario($db);
$prestamo = new Prestamo($db);

// Función para redirigir con mensaje
function redirigirConMensaje($mensaje, $tipo = 'success', $accion = 'prestamos') {
    $url = "index.php?accion=$accion&mensaje=" . urlencode($mensaje) . "&tipo=" . $tipo;
    header("Location: $url");
    exit();
}

// Verificar si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirConMensaje('Método no permitido', 'danger');
}

// Obtener la acción
$accion = isset($_POST['accion']) ? $_POST['accion'] : '';

if ($accion === 'crear') {
    // Crear nuevo préstamo
    $prestamo->libro_id = htmlspecialchars(strip_tags($_POST['libro_id']));
    $prestamo->usuario_id = htmlspecialchars(strip_tags($_POST['usuario_id']));
    $prestamo->fecha_prestamo = htmlspecialchars(strip_tags($_POST['fecha_prestamo']));
    $prestamo->fecha_devolucion_prevista = htmlspecialchars(strip_tags($_POST['fecha_devolucion_prevista']));
    $prestamo->estado = 'activo';

    // Validaciones
    if (empty($prestamo->libro_id) || empty($prestamo->usuario_id) ||
        empty($prestamo->fecha_prestamo) || empty($prestamo->fecha_devolucion_prevista)) {
        redirigirConMensaje('Todos los campos son obligatorios', 'danger');
    }

    // Verificar que el libro esté disponible
    if (!$prestamo->libroEstaDisponible($prestamo->libro_id)) {
        redirigirConMensaje('El libro seleccionado no está disponible', 'danger');
    }

    // Verificar que el usuario esté activo
    $usuario->id = $prestamo->usuario_id;
    if (!$usuario->buscarPorId() || $usuario->estado !== 'activo') {
        redirigirConMensaje('El usuario seleccionado no está activo', 'danger');
    }

    // Verificar que el usuario no tenga préstamos activos
    if ($prestamo->usuarioTienePrestamosActivos($prestamo->usuario_id)) {
        redirigirConMensaje('El usuario ya tiene un préstamo activo', 'danger');
    }

    // Crear el préstamo
    if ($prestamo->crear()) {
        redirigirConMensaje('Préstamo registrado exitosamente', 'success');
    } else {
        redirigirConMensaje('Error al registrar el préstamo', 'danger');
    }

} elseif ($accion === 'editar') {
    // Editar préstamo existente
    $prestamo->id = htmlspecialchars(strip_tags($_POST['id']));
    $prestamo->libro_id = htmlspecialchars(strip_tags($_POST['libro_id']));
    $prestamo->usuario_id = htmlspecialchars(strip_tags($_POST['usuario_id']));
    $prestamo->fecha_prestamo = htmlspecialchars(strip_tags($_POST['fecha_prestamo']));
    $prestamo->fecha_devolucion_prevista = htmlspecialchars(strip_tags($_POST['fecha_devolucion_prevista']));
    $prestamo->estado = htmlspecialchars(strip_tags($_POST['estado']));

    // Si hay fecha de devolución real, establecerla
    if (!empty($_POST['fecha_devolucion_real'])) {
        $prestamo->fecha_devolucion_real = htmlspecialchars(strip_tags($_POST['fecha_devolucion_real']));
    } else {
        $prestamo->fecha_devolucion_real = null;
    }

    // Validaciones
    if (empty($prestamo->id) || empty($prestamo->libro_id) || empty($prestamo->usuario_id) ||
        empty($prestamo->fecha_prestamo) || empty($prestamo->fecha_devolucion_prevista)) {
        redirigirConMensaje('Todos los campos son obligatorios', 'danger');
    }

    // Verificar que el préstamo existe
    if (!$prestamo->buscarPorId()) {
        redirigirConMensaje('Préstamo no encontrado', 'danger');
    }

    // Verificar que el usuario esté activo
    $usuario->id = $prestamo->usuario_id;
    if (!$usuario->buscarPorId() || $usuario->estado !== 'activo') {
        redirigirConMensaje('El usuario seleccionado no está activo', 'danger');
    }

    // Si el estado es devuelto, verificar fecha de devolución real
    if ($prestamo->estado === 'devuelto' && empty($prestamo->fecha_devolucion_real)) {
        redirigirConMensaje('Debe especificar la fecha de devolución real para préstamos devueltos', 'danger');
    }

    // Actualizar el préstamo
    if ($prestamo->actualizar()) {
        redirigirConMensaje('Préstamo actualizado exitosamente', 'success');
    } else {
        redirigirConMensaje('Error al actualizar el préstamo', 'danger');
    }

} else {
    redirigirConMensaje('Acción no válida', 'danger');
}
?>
