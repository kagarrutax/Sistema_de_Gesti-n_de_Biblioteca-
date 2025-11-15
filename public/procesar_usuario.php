<?php
session_start();
header("Content-Type: text/html; charset=utf-8");

// Incluir configuración y modelos
include_once '../src/config/database.php';
include_once '../src/models/Usuario.php';

// Inicializar base de datos
$database = new Database();
$db = $database->getConnection();

// Verificar conexión
if(!$db) {
    die("Error: No se pudo conectar a la base de datos.");
}

// Inicializar modelo
$usuario = new Usuario($db);

// Determinar acción
$accion = isset($_POST['accion']) ? $_POST['accion'] : '';

// Procesar formulario
if($_POST && $accion) {
    try {
        switch($accion) {
            case 'crear_usuario':
                $usuario->nombre = $_POST['nombre'];
                $usuario->email = $_POST['email'];
                $usuario->telefono = $_POST['telefono'] ?? '';
                $usuario->direccion = $_POST['direccion'] ?? '';
                $usuario->tipo = $_POST['tipo'];
                $usuario->estado = $_POST['estado'];

                // Validar email
                if(!filter_var($usuario->email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("El formato del correo electrónico no es válido.");
                }

                // Verificar si el email ya existe
                $usuario->id = 0;
                if($usuario->emailExiste()) {
                    throw new Exception("El correo electrónico ya está registrado.");
                }

                // Validar teléfono si se proporciona
                if(!empty($usuario->telefono)) {
                    $telefonoLimpio = preg_replace('/[\s\-\(\)]/', '', $usuario->telefono);
                    if(!preg_match('/^[0-9]{7,15}$/', $telefonoLimpio)) {
                        throw new Exception("El formato del teléfono no es válido.");
                    }
                }

                if($usuario->crear()) {
                    $_SESSION['mensaje'] = "✓ Usuario creado exitosamente.";
                    $_SESSION['tipoMensaje'] = 'success';
                } else {
                    throw new Exception("Error al crear el usuario.");
                }
                break;

            case 'editar_usuario':
                $usuario->id = $_POST['id'];
                $usuario->nombre = $_POST['nombre'];
                $usuario->email = $_POST['email'];
                $usuario->telefono = $_POST['telefono'] ?? '';
                $usuario->direccion = $_POST['direccion'] ?? '';
                $usuario->tipo = $_POST['tipo'];
                $usuario->estado = $_POST['estado'];

                // Validar email
                if(!filter_var($usuario->email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("El formato del correo electrónico no es válido.");
                }

                // Verificar si el email ya existe (excepto el mismo usuario)
                if($usuario->emailExiste()) {
                    throw new Exception("El correo electrónico ya está registrado por otro usuario.");
                }

                // Validar teléfono si se proporciona
                if(!empty($usuario->telefono)) {
                    $telefonoLimpio = preg_replace('/[\s\-\(\)]/', '', $usuario->telefono);
                    if(!preg_match('/^[0-9]{7,15}$/', $telefonoLimpio)) {
                        throw new Exception("El formato del teléfono no es válido.");
                    }
                }

                if($usuario->actualizar()) {
                    $_SESSION['mensaje'] = "✓ Usuario actualizado exitosamente.";
                    $_SESSION['tipoMensaje'] = 'success';
                } else {
                    throw new Exception("Error al actualizar el usuario.");
                }
                break;

            default:
                throw new Exception("Acción no válida.");
        }

        // Redireccionar a la lista de usuarios
        header("Location: index.php?accion=usuarios");
        exit;

    } catch(Exception $e) {
        $_SESSION['mensaje'] = "✗ Error: " . $e->getMessage();
        $_SESSION['tipoMensaje'] = 'error';

        // Redireccionar de vuelta al formulario
        $redirect = $accion == 'crear_usuario' ? 'crear_usuario' : 'editar_usuario';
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
?>
