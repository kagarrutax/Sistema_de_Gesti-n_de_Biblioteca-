<?php
session_start();
header("Content-Type: text/html; charset=utf-8");

// Incluir configuración y modelos
include_once 'src/config/database.php';
include_once 'src/models/Libro.php';
include_once 'src/models/Usuario.php';
include_once 'src/models/Prestamo.php';

// Inicializar base de datos
$database = new Database();
$db = $database->getConnection();

// Verificar conexión
if(!$db) {
    die("Error: No se pudo conectar a la base de datos.");
}

// Inicializar modelos
$libro = new Libro($db);
$usuario = new Usuario($db);
$prestamo = new Prestamo($db);

// Determinar acción
$accion = isset($_GET['accion']) ? $_GET['accion'] : 'inicio';

// Obtener mensaje de sesión si existe
$mensaje = isset($_SESSION['mensaje']) ? $_SESSION['mensaje'] : '';
$tipoMensaje = isset($_SESSION['tipoMensaje']) ? $_SESSION['tipoMensaje'] : 'info';

// Limpiar mensajes de sesión
unset($_SESSION['mensaje']);
unset($_SESSION['tipoMensaje']);

// Lógica según la acción
switch($accion) {
    case 'inicio':
        // No se necesita lógica adicional para la página de inicio
        break;

    case 'libros':
        // La lógica se maneja en la vista libros.php
        break;

    case 'usuarios':
        // Obtener usuarios
        $stmt = $usuario->leer();
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;

    case 'prestamos':
        // Verificar préstamos vencidos
        $prestamo->verificarVencidos();
        // Obtener préstamos
        $stmt = $prestamo->leer();
        $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;

    case 'crear_libro':
    case 'editar_libro':
        // La lógica se maneja en form_libro.php
        break;

    case 'crear_usuario':
    case 'editar_usuario':
        // La lógica se maneja en form_usuario.php
        break;

    case 'crear_prestamo':
    case 'editar_prestamo':
        // La lógica se maneja en form_prestamo.php
        break;

    case 'devolver_libro':
        // Procesar devolución de libro
        if (isset($_GET['id'])) {
            $prestamo->id = $_GET['id'];
            if ($prestamo->buscarPorId()) {
                $prestamo->fecha_devolucion_real = date('Y-m-d');
                $prestamo->estado = 'devuelto';
                if ($prestamo->actualizar()) {
                    $_SESSION['mensaje'] = "✓ Libro devuelto exitosamente.";
                    $_SESSION['tipoMensaje'] = 'success';
                } else {
                    $_SESSION['mensaje'] = "✗ Error al devolver el libro.";
                    $_SESSION['tipoMensaje'] = 'error';
                }
            }
        }
        header("Location: index.php?accion=prestamos");
        exit;

    case 'eliminar_prestamo':
        // Eliminar préstamo
        if (isset($_GET['id'])) {
            $prestamo->id = $_GET['id'];
            if ($prestamo->eliminar()) {
                $_SESSION['mensaje'] = "✓ Préstamo eliminado exitosamente.";
                $_SESSION['tipoMensaje'] = 'success';
            } else {
                $_SESSION['mensaje'] = "✗ Error al eliminar el préstamo.";
                $_SESSION['tipoMensaje'] = 'error';
            }
        }
        header("Location: index.php?accion=prestamos");
        exit;

    case 'eliminar_libro':
        // Eliminar libro
        if (isset($_GET['id'])) {
            $libro->id = $_GET['id'];
            if ($libro->eliminar()) {
                $_SESSION['mensaje'] = "✓ Libro eliminado exitosamente.";
                $_SESSION['tipoMensaje'] = 'success';
            } else {
                $_SESSION['mensaje'] = "✗ Error al eliminar el libro. Puede tener préstamos asociados.";
                $_SESSION['tipoMensaje'] = 'error';
            }
        }
        header("Location: index.php?accion=libros");
        exit;

    case 'eliminar_usuario':
        // Eliminar usuario
        if (isset($_GET['id'])) {
            $usuario->id = $_GET['id'];
            if ($usuario->eliminar()) {
                $_SESSION['mensaje'] = "✓ Usuario eliminado exitosamente.";
                $_SESSION['tipoMensaje'] = 'success';
            } else {
                $_SESSION['mensaje'] = "✗ Error al eliminar el usuario. Puede tener préstamos asociados.";
                $_SESSION['tipoMensaje'] = 'error';
            }
        }
        header("Location: index.php?accion=usuarios");
        exit;

    default:
        // Acción no reconocida, redireccionar al inicio
        header("Location: index.php?accion=inicio");
        exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Biblioteca</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .sidebar {
            background: linear-gradient(180deg, #343a40 0%, #212529 100%);
            min-height: 100vh;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
            padding: 0.75rem 1rem;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,.1);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: #007bff;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block sidebar">
                <div class="sidebar-sticky">
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>MENÚ</span>
                    </h6>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= $accion == 'inicio' ? 'active' : '' ?>" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $accion == 'libros' ? 'active' : '' ?>" href="?accion=libros">
                                <i class="fas fa-book"></i> Libros
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $accion == 'usuarios' ? 'active' : '' ?>" href="?accion=usuarios">
                                <i class="fas fa-users"></i> Usuarios
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <?php
                // Mostrar mensajes de éxito/error
                if (!empty($mensaje)) {
                    $claseAlerta = $tipoMensaje == 'success' ? 'alert-success' :
                                   ($tipoMensaje == 'error' ? 'alert-danger' : 'alert-info');
                    echo "<div class='alert $claseAlerta alert-dismissible fade show' role='alert'>
                            <i class='fas fa-info-circle'></i> " . htmlspecialchars($mensaje) . "
                            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                          </div>";
                }
                ?>

                <?php if ($accion == 'usuarios'): ?>
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-users"></i> Gestión de Usuarios</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="?accion=crear_usuario" class="btn btn-success">
                            <i class="fas fa-plus"></i> Nuevo Usuario
                        </a>
                    </div>
                </div>
                <?php elseif ($accion == 'prestamos'): ?>
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2"><i class="fas fa-exchange-alt"></i> Gestión de Préstamos</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="form_prestamo.php" class="btn btn-success">
                            <i class="fas fa-plus"></i> Nuevo Préstamo
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($accion == 'usuarios'): ?>
                <!-- Filtros -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <form method="GET" class="row g-3">
                                    <input type="hidden" name="accion" value="usuarios">
                                    <div class="col-md-4">
                                        <input type="text" class="form-control" name="buscar"
                                               placeholder="Buscar por nombre o email..."
                                               value="<?= isset($_GET['buscar']) ? htmlspecialchars($_GET['buscar']) : '' ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" name="tipo">
                                            <option value="">Todos los tipos</option>
                                            <option value="estudiante" <?= isset($_GET['tipo']) && $_GET['tipo'] == 'estudiante' ? 'selected' : '' ?>>Estudiante</option>
                                            <option value="profesor" <?= isset($_GET['tipo']) && $_GET['tipo'] == 'profesor' ? 'selected' : '' ?>>Profesor</option>
                                            <option value="administrativo" <?= isset($_GET['tipo']) && $_GET['tipo'] == 'administrativo' ? 'selected' : '' ?>>Administrativo</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" name="estado">
                                            <option value="">Todos los estados</option>
                                            <option value="activo" <?= isset($_GET['estado']) && $_GET['estado'] == 'activo' ? 'selected' : '' ?>>Activo</option>
                                            <option value="inactivo" <?= isset($_GET['estado']) && $_GET['estado'] == 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-search"></i> Buscar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php elseif ($accion == 'prestamos'): ?>
                <!-- Estadísticas rápidas -->
                <div class="row mb-3">
                    <?php
                    $statsQuery = "SELECT
                        SUM(CASE WHEN estado='activo' THEN 1 ELSE 0 END) as activos,
                        SUM(CASE WHEN estado='devuelto' THEN 1 ELSE 0 END) as devueltos,
                        SUM(CASE WHEN estado='vencido' THEN 1 ELSE 0 END) as vencidos,
                        COUNT(*) as total
                    FROM prestamos";
                    $statsStmt = $db->query($statsQuery);
                    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
                    ?>

                    <div class="col-md-3">
                        <div class="card bg-primary text-white shadow">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small">Activos</div>
                                        <div class="h3 mb-0"><?= $stats['activos'] ?></div>
                                    </div>
                                    <div><i class="fas fa-book-reader fa-2x"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white shadow">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small">Devueltos</div>
                                        <div class="h3 mb-0"><?= $stats['devueltos'] ?></div>
                                    </div>
                                    <div><i class="fas fa-check-circle fa-2x"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-danger text-white shadow">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small">Vencidos</div>
                                        <div class="h3 mb-0"><?= $stats['vencidos'] ?></div>
                                    </div>
                                    <div><i class="fas fa-exclamation-triangle fa-2x"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white shadow">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small">Total</div>
                                        <div class="h3 mb-0"><?= $stats['total'] ?></div>
                                    </div>
                                    <div><i class="fas fa-list fa-2x"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <form method="GET" class="row g-3">
                                    <input type="hidden" name="accion" value="prestamos">
                                    <div class="col-md-3">
                                        <input type="text" class="form-control" name="buscar"
                                               placeholder="Buscar libro o usuario..."
                                               value="<?= isset($_GET['buscar']) ? htmlspecialchars($_GET['buscar']) : '' ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" name="estado">
                                            <option value="">Todos los estados</option>
                                            <option value="activo" <?= isset($_GET['estado']) && $_GET['estado'] == 'activo' ? 'selected' : '' ?>>Activo</option>
                                            <option value="devuelto" <?= isset($_GET['estado']) && $_GET['estado'] == 'devuelto' ? 'selected' : '' ?>>Devuelto</option>
                                            <option value="vencido" <?= isset($_GET['estado']) && $_GET['estado'] == 'vencido' ? 'selected' : '' ?>>Vencido</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="date" class="form-control" name="fecha_desde"
                                               value="<?= isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '' ?>">
                                    </div>
                                    <div class="col-md-3">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-search"></i> Buscar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($accion == 'usuarios'): ?>
                <!-- Tabla de usuarios -->
                <div class="card shadow">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Teléfono</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Fecha Registro</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($usuarios) > 0): ?>
                                        <?php
                                        // Aplicar filtros si existen
                                        $usuariosFiltrados = $usuarios;

                                        if(isset($_GET['buscar']) && $_GET['buscar'] != '') {
                                            $buscar = strtolower($_GET['buscar']);
                                            $usuariosFiltrados = array_filter($usuariosFiltrados, function($u) use ($buscar) {
                                                return strpos(strtolower($u['nombre']), $buscar) !== false ||
                                                       strpos(strtolower($u['email']), $buscar) !== false;
                                            });
                                        }

                                        if(isset($_GET['tipo']) && $_GET['tipo'] != '') {
                                            $usuariosFiltrados = array_filter($usuariosFiltrados, function($u) {
                                                return $u['tipo'] == $_GET['tipo'];
                                            });
                                        }

                                        if(isset($_GET['estado']) && $_GET['estado'] != '') {
                                            $usuariosFiltrados = array_filter($usuariosFiltrados, function($u) {
                                                return $u['estado'] == $_GET['estado'];
                                            });
                                        }

                                        foreach($usuariosFiltrados as $usu):
                                        ?>
                                            <tr>
                                                <td><?= $usu['id'] ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($usu['nombre']) ?></strong>
                                                </td>
                                                <td>
                                                    <i class="fas fa-envelope text-muted"></i>
                                                    <?= htmlspecialchars($usu['email']) ?>
                                                </td>
                                                <td>
                                                    <i class="fas fa-phone text-muted"></i>
                                                    <?= htmlspecialchars($usu['telefono']) ?>
                                                </td>
                                                <td>
                                                    <span class="badge
                                                        <?= $usu['tipo'] == 'estudiante' ? 'bg-primary' :
                                                           ($usu['tipo'] == 'profesor' ? 'bg-info' : 'bg-secondary') ?>">
                                                        <?= ucfirst($usu['tipo']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge
                                                        <?= $usu['estado'] == 'activo' ? 'bg-success' : 'bg-danger' ?>">
                                                        <?= ucfirst($usu['estado']) ?>
                                                    </span>
                                                </td>
                                                <td><?= date('d/m/Y', strtotime($usu['fecha_registro'])) ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="?accion=editar_usuario&id=<?= $usu['id'] ?>"
                                                           class="btn btn-sm btn-primary" title="Editar">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button class="btn btn-sm btn-danger"
                                                                onclick="confirmarEliminacion(<?= $usu['id'] ?>, '<?= htmlspecialchars($usu['nombre']) ?>')"
                                                                title="Eliminar">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>

                                        <?php if(count($usuariosFiltrados) == 0): ?>
                                            <tr>
                                                <td colspan="8" class="text-center">
                                                    <div class="alert alert-warning mb-0">
                                                        <i class="fas fa-search"></i> No se encontraron usuarios con los criterios especificados
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                <div class="alert alert-info mb-0">
                                                    <i class="fas fa-info-circle"></i> No hay usuarios registrados
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if(count($usuarios) > 0): ?>
                            <div class="mt-3">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i>
                                    Mostrando <?= count($usuariosFiltrados) ?> de <?= count($usuarios) ?> usuarios
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php elseif ($accion == 'prestamos'): ?>
                <!-- Tabla de préstamos -->
                <div class="card shadow">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Libro</th>
                                        <th>Usuario</th>
                                        <th>Fecha Préstamo</th>
                                        <th>Devolución Prevista</th>
                                        <th>Devolución Real</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($prestamos) > 0): ?>
                                        <?php
                                        // Aplicar filtros
                                        $prestamosFiltrados = $prestamos;

                                        if(isset($_GET['buscar']) && $_GET['buscar'] != '') {
                                            $buscar = strtolower($_GET['buscar']);
                                            $prestamosFiltrados = array_filter($prestamosFiltrados, function($p) use ($buscar) {
                                                return strpos(strtolower($p['libro_titulo']), $buscar) !== false ||
                                                       strpos(strtolower($p['usuario_nombre']), $buscar) !== false;
                                            });
                                        }

                                        if(isset($_GET['estado']) && $_GET['estado'] != '') {
                                            $prestamosFiltrados = array_filter($prestamosFiltrados, function($p) {
                                                return $p['estado'] == $_GET['estado'];
                                            });
                                        }

                                        if(isset($_GET['fecha_desde']) && $_GET['fecha_desde'] != '') {
                                            $prestamosFiltrados = array_filter($prestamosFiltrados, function($p) {
                                                return $p['fecha_prestamo'] >= $_GET['fecha_desde'];
                                            });
                                        }

                                        foreach($prestamosFiltrados as $prest):
                                            // Verificar si está próximo a vencer
                                            $proximoVencer = false;
                                            if($prest['estado'] == 'activo') {
                                                $fechaDevolucion = new DateTime($prest['fecha_devolucion_prevista']);
                                                $hoy = new DateTime();
                                                $diferencia = $hoy->diff($fechaDevolucion);
                                                if($diferencia->days <= 3 && $fechaDevolucion > $hoy) {
                                                    $proximoVencer = true;
                                                }
                                            }
                                        ?>
                                            <tr class="<?= $proximoVencer ? 'table-warning' : '' ?>">
                                                <td><?= $prest['id'] ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($prest['libro_titulo']) ?></strong><br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-user-edit"></i>
                                                        <?= htmlspecialchars($prest['libro_autor']) ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <strong><?= htmlspecialchars($prest['usuario_nombre']) ?></strong><br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-envelope"></i>
                                                        <?= htmlspecialchars($prest['usuario_email']) ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <i class="fas fa-calendar-check text-success"></i>
                                                    <?= date('d/m/Y', strtotime($prest['fecha_prestamo'])) ?>
                                                </td>
                                                <td>
                                                    <i class="fas fa-calendar-alt text-primary"></i>
                                                    <?= date('d/m/Y', strtotime($prest['fecha_devolucion_prevista'])) ?>
                                                    <?php if($proximoVencer): ?>
                                                        <br><span class="badge bg-warning">
                                                            <i class="fas fa-clock"></i> Próximo a vencer
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if($prest['fecha_devolucion_real']): ?>
                                                        <i class="fas fa-calendar-check text-success"></i>
                                                        <?= date('d/m/Y', strtotime($prest['fecha_devolucion_real'])) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge
                                                        <?= $prest['estado'] == 'activo' ? 'bg-primary' :
                                                           ($prest['estado'] == 'devuelto' ? 'bg-success' : 'bg-danger') ?>">
                                                        <?= ucfirst($prest['estado']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <?php if($prest['estado'] == 'activo' || $prest['estado'] == 'vencido'): ?>
                                                            <button class="btn btn-sm btn-success"
                                                                    onclick="registrarDevolucion(<?= $prest['id'] ?>, '<?= htmlspecialchars($prest['libro_titulo']) ?>')"
                                                                    title="Registrar devolución">
                                                                <i class="fas fa-undo"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <a href="form_prestamo.php?id=<?= $prest['id'] ?>"
                                                           class="btn btn-sm btn-primary" title="Editar">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button class="btn btn-sm btn-danger"
                                                                onclick="confirmarEliminacionPrestamo(<?= $prest['id'] ?>)"
                                                                title="Eliminar">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>

                                        <?php if(count($prestamosFiltrados) == 0): ?>
                                            <tr>
                                                <td colspan="8" class="text-center">
                                                    <div class="alert alert-warning mb-0">
                                                        <i class="fas fa-search"></i> No se encontraron préstamos con los criterios especificados
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                <div class="alert alert-info mb-0">
                                                    <i class="fas fa-info-circle"></i> No hay préstamos registrados
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if(count($prestamos) > 0): ?>
                            <div class="mt-3">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i>
                                    Mostrando <?= count($prestamosFiltrados) ?> de <?= count($prestamos) ?> préstamos
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="js/app.js"></script>
</body>
</html>
