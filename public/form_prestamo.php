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

$esEdicion = false;
$prestamoActual = null;

// Obtener libros disponibles
$queryLibrosDisponibles = "SELECT id, titulo, autor FROM libros WHERE estado = 'disponible' ORDER BY titulo";
$stmtLibros = $db->query($queryLibrosDisponibles);
$librosDisponibles = $stmtLibros->fetchAll(PDO::FETCH_ASSOC);

// Obtener usuarios activos
$stmtUsuarios = $usuario->leerActivos();
$usuariosActivos = $stmtUsuarios->fetchAll(PDO::FETCH_ASSOC);

if(isset($_GET['id'])) {
    $esEdicion = true;
    $prestamo->id = $_GET['id'];
    if($prestamo->buscarPorId()) {
        $prestamoActual = [
            'id' => $prestamo->id,
            'libro_id' => $prestamo->libro_id,
            'usuario_id' => $prestamo->usuario_id,
            'fecha_prestamo' => $prestamo->fecha_prestamo,
            'fecha_devolucion_prevista' => $prestamo->fecha_devolucion_prevista,
            'fecha_devolucion_real' => $prestamo->fecha_devolucion_real,
            'estado' => $prestamo->estado
        ];

        // Si es edición, también incluir el libro actual aunque esté prestado
        if($prestamoActual['estado'] != 'devuelto') {
            $queryLibroActual = "SELECT id, titulo, autor FROM libros WHERE id = ?";
            $stmtLibroActual = $db->prepare($queryLibroActual);
            $stmtLibroActual->execute([$prestamoActual['libro_id']]);
            $libroActual = $stmtLibroActual->fetch(PDO::FETCH_ASSOC);
            if($libroActual && !in_array($libroActual, $librosDisponibles)) {
                $librosDisponibles[] = $libroActual;
            }
        }
    }
}

// Calcular fecha de devolución prevista (15 días después)
$fechaHoy = date('Y-m-d');
$fechaDevolucionDefault = date('Y-m-d', strtotime('+15 days'));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Biblioteca - <?= $esEdicion ? 'Editar' : 'Nuevo' ?> Préstamo</title>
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
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="index.php?accion=libros">
                                <i class="fas fa-book"></i> Libros
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="index.php?accion=usuarios">
                                <i class="fas fa-users"></i> Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php?accion=prestamos">
                                <i class="fas fa-exchange-alt"></i> Préstamos
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-hand-holding"></i>
                        <?= $esEdicion ? 'Editar Préstamo' : 'Nuevo Préstamo' ?>
                    </h1>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card shadow">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-clipboard-list"></i> Información del Préstamo
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if(count($librosDisponibles) == 0 && !$esEdicion): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <strong>No hay libros disponibles</strong><br>
                                        Todos los libros están prestados o en mantenimiento. No se puede registrar un nuevo préstamo.
                                    </div>
                                    <a href="index.php?accion=prestamos" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i> Volver
                                    </a>
                                <?php elseif(count($usuariosActivos) == 0): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <strong>No hay usuarios activos</strong><br>
                                        Debe registrar al menos un usuario activo para poder realizar préstamos.
                                    </div>
                                    <a href="index.php?accion=prestamos" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i> Volver
                                    </a>
                                <?php else: ?>
                                    <form method="POST" action="procesar_prestamo.php" id="formPrestamo">
                                        <?php if($esEdicion): ?>
                                            <input type="hidden" name="id" value="<?= $prestamoActual['id'] ?>">
                                            <input type="hidden" name="accion" value="editar">
                                        <?php else: ?>
                                            <input type="hidden" name="accion" value="crear">
                                        <?php endif; ?>

                                        <!-- Selección de libro -->
                                        <div class="mb-3">
                                            <label for="libro_id" class="form-label">
                                                <i class="fas fa-book"></i> Libro *
                                            </label>
                                            <select class="form-select form-select-lg" id="libro_id" name="libro_id" required>
                                                <option value="">Seleccione un libro</option>
                                                <?php foreach($librosDisponibles as $lib): ?>
                                                    <option value="<?= $lib['id'] ?>"
                                                            <?= $esEdicion && $prestamoActual['libro_id'] == $lib['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($lib['titulo']) ?> - <?= htmlspecialchars($lib['autor']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">
                                                Seleccione el libro que desea prestar (solo libros disponibles)
                                            </div>
                                        </div>

                                        <!-- Selección de usuario -->
                                        <div class="mb-3">
                                            <label for="usuario_id" class="form-label">
                                                <i class="fas fa-user"></i> Usuario *
                                            </label>
                                            <select class="form-select form-select-lg" id="usuario_id" name="usuario_id" required>
                                                <option value="">Seleccione un usuario</option>
                                                <?php foreach($usuariosActivos as $usu): ?>
                                                    <option value="<?= $usu['id'] ?>"
                                                            <?= $esEdicion && $prestamoActual['usuario_id'] == $usu['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($usu['nombre']) ?> - <?= ucfirst($usu['tipo']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">
                                                Seleccione el usuario que realizará el préstamo
                                            </div>
                                        </div>

                                        <hr>

                                        <div class="row">
                                            <!-- Fecha de préstamo -->
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="fecha_prestamo" class="form-label">
                                                        <i class="fas fa-calendar-check"></i> Fecha de Préstamo *
                                                    </label>
                                                    <input type="date" class="form-control" id="fecha_prestamo" name="fecha_prestamo"
                                                           value="<?= $esEdicion ? $prestamoActual['fecha_prestamo'] : $fechaHoy ?>"
                                                           max="<?= $fechaHoy ?>"
                                                           required>
                                                    <div class="form-text">Fecha en que se realiza el préstamo</div>
                                                </div>
                                            </div>

                                            <!-- Fecha de devolución prevista -->
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="fecha_devolucion_prevista" class="form-label">
                                                        <i class="fas fa-calendar-alt"></i> Fecha de Devolución Prevista *
                                                    </label>
                                                    <input type="date" class="form-control" id="fecha_devolucion_prevista"
                                                           name="fecha_devolucion_prevista"
                                                           value="<?= $esEdicion ? $prestamoActual['fecha_devolucion_prevista'] : $fechaDevolucionDefault ?>"
                                                           min="<?= $fechaHoy ?>"
                                                           required>
                                                    <div class="form-text">Fecha límite para devolver (por defecto 15 días)</div>
                                                </div>
                                            </div>
                                        </div>

                                        <?php if($esEdicion): ?>
                                            <!-- Fecha de devolución real (solo en edición) -->
                                            <div class="mb-3">
                                                <label for="fecha_devolucion_real" class="form-label">
                                                    <i class="fas fa-calendar-check"></i> Fecha de Devolución Real
                                                </label>
                                                <input type="date" class="form-control" id="fecha_devolucion_real"
                                                       name="fecha_devolucion_real"
                                                       value="<?= $prestamoActual['fecha_devolucion_real'] ?>"
                                                       max="<?= $fechaHoy ?>">
                                                <div class="form-text">
                                                    Deje vacío si el libro aún no ha sido devuelto
                                                </div>
                                            </div>

                                            <!-- Estado -->
                                            <div class="mb-3">
                                                <label for="estado" class="form-label">
                                                    <i class="fas fa-info-circle"></i> Estado del Préstamo
                                                </label>
                                                <select class="form-select" id="estado" name="estado" required>
                                                    <option value="activo" <?= $prestamoActual['estado'] == 'activo' ? 'selected' : '' ?>>
                                                        Activo
                                                    </option>
                                                    <option value="devuelto" <?= $prestamoActual['estado'] == 'devuelto' ? 'selected' : '' ?>>
                                                        Devuelto
                                                    </option>
                                                    <option value="vencido" <?= $prestamoActual['estado'] == 'vencido' ? 'selected' : '' ?>>
                                                        Vencido
                                                    </option>
                                                </select>
                                            </div>
                                        <?php else: ?>
                                            <input type="hidden" name="estado" value="activo">
                                        <?php endif; ?>

                                        <!-- Botones -->
                                        <hr>
                                        <div class="mb-3">
                                            <button type="submit" class="btn btn-success btn-lg">
                                                <i class="fas fa-save"></i>
                                                <?= $esEdicion ? 'Actualizar Préstamo' : 'Registrar Préstamo' ?>
                                            </button>
                                            <a href="index.php?accion=prestamos" class="btn btn-secondary btn-lg">
                                                <i class="fas fa-times"></i> Cancelar
                                            </a>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Panel de información -->
                    <div class="col-md-4">
                        <div class="card shadow mb-3">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0"><i class="fas fa-info-circle"></i> Información</h6>
                            </div>
                            <div class="card-body">
                                <h6><i class="fas fa-book-reader text-primary"></i> Políticas de Préstamo</h6>
                                <ul class="small">
                                    <li>Período estándar: <strong>15 días</strong></li>
                                    <li>Solo libros disponibles</li>
                                    <li>Solo usuarios activos</li>
                                    <li>Un libro por préstamo</li>
                                </ul>

                                <hr>

                                <h6><i class="fas fa-exclamation-triangle text-warning"></i> Recordatorio</h6>
                                <p class="small mb-0">
                                    El sistema verifica automáticamente los préstamos vencidos y actualiza su estado.
                                </p>
                            </div>
                        </div>

                        <div class="card shadow">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0"><i class="fas fa-chart-line"></i> Resumen</h6>
                            </div>
                            <div class="card-body">
                                <?php
                                $queryResumen = "SELECT COUNT(*) as total FROM prestamos WHERE estado='activo'";
                                $stmtResumen = $db->query($queryResumen);
                                $resumen = $stmtResumen->fetch(PDO::FETCH_ASSOC);
                                ?>
                                <p class="mb-2">
                                    <i class="fas fa-books text-primary"></i>
                                    Libros disponibles: <strong><?= count($librosDisponibles) ?></strong>
                                </p>
                                <p class="mb-2">
                                    <i class="fas fa-users text-success"></i>
                                    Usuarios activos: <strong><?= count($usuariosActivos) ?></strong>
                                </p>
                                <p class="mb-0">
                                    <i class="fas fa-exchange-alt text-info"></i>
                                    Préstamos activos: <strong><?= $resumen['total'] ?></strong>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="js/app.js"></script>
    <script>
    // Validación específica del formulario de préstamo
    document.getElementById('formPrestamo')?.addEventListener('submit', function(e) {
        const fechaPrestamo = new Date(document.getElementById('fecha_prestamo').value);
        const fechaDevolucion = new Date(document.getElementById('fecha_devolucion_prevista').value);

        if(fechaDevolucion <= fechaPrestamo) {
            e.preventDefault();
            mostrarNotificacion('La fecha de devolución debe ser posterior a la fecha de préstamo', 'error');
            return false;
        }

        const diferenciaDias = (fechaDevolucion - fechaPrestamo) / (1000 * 60 * 60 * 24);
        if(diferenciaDias > 30) {
            if(!confirm('El período de préstamo es mayor a 30 días. ¿Desea continuar?')) {
                e.preventDefault();
                return false;
            }
        }
    });

    // Auto-calcular fecha de devolución cuando cambia la fecha de préstamo
    document.getElementById('fecha_prestamo')?.addEventListener('change', function() {
        const fechaPrestamo = new Date(this.value);
        fechaPrestamo.setDate(fechaPrestamo.getDate() + 15);

        const year = fechaPrestamo.getFullYear();
        const month = String(fechaPrestamo.getMonth() + 1).padStart(2, '0');
        const day = String(fechaPrestamo.getDate()).padStart(2, '0');

        document.getElementById('fecha_devolucion_prevista').value = `${year}-${month}-${day}`;
    });
    </script>
</body>
</html>
