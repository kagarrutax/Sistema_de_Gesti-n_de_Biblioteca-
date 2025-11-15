<?php
// ========================================
// SISTEMA DE GESTIÓN DE BIBLIOTECA - SIMPLIFICADO
// ========================================

session_start();

// CONFIGURACIÓN DE BASE DE DATOS
$host = "localhost";
$dbname = "biblioteca_db";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// VARIABLES
$accion = $_GET['accion'] ?? 'inicio';
$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);

// ========================================
// PROCESAR ACCIONES
// ========================================

// LIBROS
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $accion == 'guardar_libro') {
    $id = $_POST['id'] ?? null;
    $titulo = $_POST['titulo'];
    $autor = $_POST['autor'];
    $isbn = $_POST['isbn'] ?? '';
    $categoria = $_POST['categoria'] ?? '';
    $estado = $_POST['estado'];

    if ($id) {
        $sql = "UPDATE libros SET titulo=?, autor=?, isbn=?, categoria=?, estado=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$titulo, $autor, $isbn, $categoria, $estado, $id]);
        $_SESSION['mensaje'] = "Libro actualizado correctamente";
    } else {
        $sql = "INSERT INTO libros (titulo, autor, isbn, categoria, estado) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$titulo, $autor, $isbn, $categoria, $estado]);
        $_SESSION['mensaje'] = "Libro creado correctamente";
    }
    header("Location: ?accion=libros");
    exit;
}

if (isset($_GET['eliminar_libro'])) {
    $sql = "DELETE FROM libros WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_GET['eliminar_libro']]);
    $_SESSION['mensaje'] = "Libro eliminado";
    header("Location: ?accion=libros");
    exit;
}

// USUARIOS
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $accion == 'guardar_usuario') {
    $id = $_POST['id'] ?? null;
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $telefono = $_POST['telefono'] ?? '';
    $tipo = $_POST['tipo'];
    $estado = $_POST['estado'];

    if ($id) {
        $sql = "UPDATE usuarios SET nombre=?, email=?, telefono=?, tipo=?, estado=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$nombre, $email, $telefono, $tipo, $estado, $id]);
        $_SESSION['mensaje'] = "Usuario actualizado correctamente";
    } else {
        $sql = "INSERT INTO usuarios (nombre, email, telefono, tipo, estado) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$nombre, $email, $telefono, $tipo, $estado]);
        $_SESSION['mensaje'] = "Usuario creado correctamente";
    }
    header("Location: ?accion=usuarios");
    exit;
}

if (isset($_GET['eliminar_usuario'])) {
    $sql = "DELETE FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_GET['eliminar_usuario']]);
    $_SESSION['mensaje'] = "Usuario eliminado";
    header("Location: ?accion=usuarios");
    exit;
}

// PRÉSTAMOS
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $accion == 'guardar_prestamo') {
    $libro_id = $_POST['libro_id'];
    $usuario_id = $_POST['usuario_id'];
    $fecha_prestamo = $_POST['fecha_prestamo'];
    $fecha_devolucion = $_POST['fecha_devolucion'];

    $sql = "INSERT INTO prestamos (libro_id, usuario_id, fecha_prestamo, fecha_devolucion_prevista, estado)
            VALUES (?, ?, ?, ?, 'activo')";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$libro_id, $usuario_id, $fecha_prestamo, $fecha_devolucion]);

    $sql = "UPDATE libros SET estado='prestado' WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$libro_id]);

    $_SESSION['mensaje'] = "Préstamo registrado correctamente";
    header("Location: ?accion=prestamos");
    exit;
}

if (isset($_GET['devolver'])) {
    $sql = "UPDATE prestamos SET estado='devuelto', fecha_devolucion_real=CURDATE() WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_GET['devolver']]);

    $sql = "SELECT libro_id FROM prestamos WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_GET['devolver']]);
    $libro_id = $stmt->fetchColumn();

    $sql = "UPDATE libros SET estado='disponible' WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$libro_id]);

    $_SESSION['mensaje'] = "Devolución registrada";
    header("Location: ?accion=prestamos");
    exit;
}

if (isset($_GET['eliminar_prestamo'])) {
    $sql = "DELETE FROM prestamos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$_GET['eliminar_prestamo']]);
    $_SESSION['mensaje'] = "Préstamo eliminado";
    header("Location: ?accion=prestamos");
    exit;
}

// Actualizar préstamos vencidos
$conn->exec("UPDATE prestamos SET estado='vencido' WHERE estado='activo' AND fecha_devolucion_prevista < CURDATE()");

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca - Sistema de Gestión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar { background: #2c3e50; min-height: 100vh; }
        .sidebar a { color: #ecf0f1; text-decoration: none; display: block; padding: 12px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #34495e; }
        .card { border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- MENÚ LATERAL -->
            <nav class="col-md-2 sidebar">
                <div class="p-3">
                    <h4 class="text-white text-center mb-4">📚 Biblioteca</h4>
                    <a href="?accion=inicio" class="<?= $accion=='inicio'?'active':'' ?>">🏠 Inicio</a>
                    <a href="?accion=libros" class="<?= $accion=='libros'?'active':'' ?>">📖 Libros</a>
                    <a href="?accion=usuarios" class="<?= $accion=='usuarios'?'active':'' ?>">👥 Usuarios</a>
                    <a href="?accion=prestamos" class="<?= $accion=='prestamos'?'active':'' ?>">🔄 Préstamos</a>
                </div>
            </nav>

            <!-- CONTENIDO PRINCIPAL -->
            <main class="col-md-10 p-4">
                <?php if($mensaje): ?>
                    <div class="alert alert-success alert-dismissible">
                        <?= $mensaje ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php
                // ========================================
                // PÁGINA DE INICIO
                // ========================================
                if ($accion == 'inicio'):
                    $stats = $conn->query("
                        SELECT
                            (SELECT COUNT(*) FROM libros) as total_libros,
                            (SELECT COUNT(*) FROM libros WHERE estado='disponible') as disponibles,
                            (SELECT COUNT(*) FROM usuarios WHERE estado='activo') as usuarios_activos,
                            (SELECT COUNT(*) FROM prestamos WHERE estado='activo') as prestamos_activos
                    ")->fetch(PDO::FETCH_ASSOC);
                ?>
                    <h2>📊 Dashboard</h2>
                    <div class="row mt-4">
                        <div class="col-md-3">
                            <div class="card text-white bg-primary">
                                <div class="card-body">
                                    <h3><?= $stats['total_libros'] ?></h3>
                                    <p>Total Libros</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-success">
                                <div class="card-body">
                                    <h3><?= $stats['disponibles'] ?></h3>
                                    <p>Disponibles</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-info">
                                <div class="card-body">
                                    <h3><?= $stats['usuarios_activos'] ?></h3>
                                    <p>Usuarios Activos</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-warning">
                                <div class="card-body">
                                    <h3><?= $stats['prestamos_activos'] ?></h3>
                                    <p>Préstamos Activos</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-3"><a href="?accion=form_libro" class="btn btn-primary w-100">➕ Nuevo Libro</a></div>
                        <div class="col-md-3"><a href="?accion=form_usuario" class="btn btn-success w-100">➕ Nuevo Usuario</a></div>
                        <div class="col-md-3"><a href="?accion=form_prestamo" class="btn btn-info w-100">➕ Nuevo Préstamo</a></div>
                        <div class="col-md-3"><a href="?accion=prestamos" class="btn btn-warning w-100">📋 Ver Préstamos</a></div>
                    </div>

                <?php
                // ========================================
                // LISTA DE LIBROS
                // ========================================
                elseif ($accion == 'libros'):
                    $libros = $conn->query("SELECT * FROM libros ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2>📖 Libros</h2>
                        <a href="?accion=form_libro" class="btn btn-primary">➕ Nuevo Libro</a>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>Autor</th>
                                        <th>ISBN</th>
                                        <th>Categoría</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($libros as $libro): ?>
                                    <tr>
                                        <td><?= $libro['id'] ?></td>
                                        <td><?= $libro['titulo'] ?></td>
                                        <td><?= $libro['autor'] ?></td>
                                        <td><?= $libro['isbn'] ?></td>
                                        <td><?= $libro['categoria'] ?></td>
                                        <td>
                                            <span class="badge bg-<?= $libro['estado']=='disponible'?'success':'warning' ?>">
                                                <?= $libro['estado'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="?accion=form_libro&id=<?= $libro['id'] ?>" class="btn btn-sm btn-warning">✏️</a>
                                            <a href="?accion=libros&eliminar_libro=<?= $libro['id'] ?>"
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('¿Eliminar este libro?')">🗑️</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php
                // ========================================
                // FORMULARIO DE LIBRO
                // ========================================
                elseif ($accion == 'form_libro'):
                    $libro = null;
                    if (isset($_GET['id'])) {
                        $stmt = $conn->prepare("SELECT * FROM libros WHERE id=?");
                        $stmt->execute([$_GET['id']]);
                        $libro = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                ?>
                    <h2><?= $libro ? '✏️ Editar' : '➕ Nuevo' ?> Libro</h2>
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="?accion=guardar_libro">
                                <?php if($libro): ?>
                                    <input type="hidden" name="id" value="<?= $libro['id'] ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label>Título *</label>
                                    <input type="text" name="titulo" class="form-control"
                                           value="<?= $libro['titulo']?? '' ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label>Autor *</label>
                                    <input type="text" name="autor" class="form-control"
                                           value="<?= $libro['autor']?? '' ?>" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>ISBN</label>
                                        <input type="text" name="isbn" class="form-control"
                                               value="<?= $libro['isbn']?? '' ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Categoría</label>
                                        <input type="text" name="categoria" class="form-control"
                                               value="<?= $libro['categoria']?? '' ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label>Estado *</label>
                                    <select name="estado" class="form-select" required>
                                        <option value="disponible" <?= ($libro['estado']??'')=='disponible'?'selected':'' ?>>Disponible</option>
                                        <option value="prestado" <?= ($libro['estado']??'')=='prestado'?'selected':'' ?>>Prestado</option>
                                        <option value="mantenimiento" <?= ($libro['estado']??'')=='mantenimiento'?'selected':'' ?>>Mantenimiento</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-success">💾 Guardar</button>
                                <a href="?accion=libros" class="btn btn-secondary">❌ Cancelar</a>
                            </form>
                        </div>
                    </div>

                <?php
                // ========================================
                // LISTA DE USUARIOS
                // ========================================
                elseif ($accion == 'usuarios'):
                    $usuarios = $conn->query("SELECT * FROM usuarios ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2>👥 Usuarios</h2>
                        <a href="?accion=form_usuario" class="btn btn-success">➕ Nuevo Usuario</a>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Teléfono</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($usuarios as $usuario): ?>
                                    <tr>
                                        <td><?= $usuario['id'] ?></td>
                                        <td><?= $usuario['nombre'] ?></td>
                                        <td><?= $usuario['email'] ?></td>
                                        <td><?= $usuario['telefono'] ?></td>
                                        <td><span class="badge bg-info"><?= $usuario['tipo'] ?></span></td>
                                        <td><span class="badge bg-<?= $usuario['estado']=='activo'?'success':'danger' ?>"><?= $usuario['estado'] ?></span></td>
                                        <td>
                                            <a href="?accion=form_usuario&id=<?= $usuario['id'] ?>" class="btn btn-sm btn-warning">✏️</a>
                                            <a href="?accion=usuarios&eliminar_usuario=<?= $usuario['id'] ?>"
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('¿Eliminar este usuario?')">🗑️</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php
                // ========================================
                // FORMULARIO DE USUARIO
                // ========================================
                elseif ($accion == 'form_usuario'):
                    $usuario = null;
                    if (isset($_GET['id'])) {
                        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id=?");
                        $stmt->execute([$_GET['id']]);
                        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                ?>
                    <h2><?= $usuario ? '✏️ Editar' : '➕ Nuevo' ?> Usuario</h2>
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="?accion=guardar_usuario">
                                <?php if($usuario): ?>
                                    <input type="hidden" name="id" value="<?= $usuario['id'] ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label>Nombre *</label>
                                    <input type="text" name="nombre" class="form-control"
                                           value="<?= $usuario['nombre']?? '' ?>" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Email *</label>
                                        <input type="email" name="email" class="form-control"
                                               value="<?= $usuario['email']?? '' ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Teléfono</label>
                                        <input type="text" name="telefono" class="form-control"
                                               value="<?= $usuario['telefono']?? '' ?>">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Tipo *</label>
                                        <select name="tipo" class="form-select" required>
                                            <option value="estudiante" <?= ($usuario['tipo']??'')=='estudiante'?'selected':'' ?>>Estudiante</option>
                                            <option value="profesor" <?= ($usuario['tipo']??'')=='profesor'?'selected':'' ?>>Profesor</option>
                                            <option value="administrativo" <?= ($usuario['tipo']??'')=='administrativo'?'selected':'' ?>>Administrativo</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Estado *</label>
                                        <select name="estado" class="form-select" required>
                                            <option value="activo" <?= ($usuario['estado']??'activo')=='activo'?'selected':'' ?>>Activo</option>
                                            <option value="inactivo" <?= ($usuario['estado']??'')=='inactivo'?'selected':'' ?>>Inactivo</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success">💾 Guardar</button>
                                <a href="?accion=usuarios" class="btn btn-secondary">❌ Cancelar</a>
                            </form>
                        </div>
                    </div>

                <?php
                // ========================================
                // LISTA DE PRÉSTAMOS
                // ========================================
                elseif ($accion == 'prestamos'):
                    $prestamos = $conn->query("
                        SELECT p.*, l.titulo, l.autor, u.nombre as usuario_nombre
                        FROM prestamos p
                        JOIN libros l ON p.libro_id = l.id
                        JOIN usuarios u ON p.usuario_id = u.id
                        ORDER BY p.id DESC
                    ")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2>🔄 Préstamos</h2>
                        <a href="?accion=form_prestamo" class="btn btn-info">➕ Nuevo Préstamo</a>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Libro</th>
                                        <th>Usuario</th>
                                        <th>Fecha Préstamo</th>
                                        <th>Devolución Prevista</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($prestamos as $prestamo): ?>
                                    <tr>
                                        <td><?= $prestamo['id'] ?></td>
                                        <td><strong><?= $prestamo['titulo'] ?></strong><br><small><?= $prestamo['autor'] ?></small></td>
                                        <td><?= $prestamo['usuario_nombre'] ?></td>
                                        <td><?= date('d/m/Y', strtotime($prestamo['fecha_prestamo'])) ?></td>
                                        <td><?= date('d/m/Y', strtotime($prestamo['fecha_devolucion_prevista'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $prestamo['estado']=='activo'?'primary':($prestamo['estado']=='devuelto'?'success':'danger') ?>">
                                                <?= $prestamo['estado'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if($prestamo['estado'] == 'activo'): ?>
                                                <a href="?accion=prestamos&devolver=<?= $prestamo['id'] ?>"
                                                   class="btn btn-sm btn-success"
                                                   onclick="return confirm('¿Registrar devolución?')">↩️ Devolver</a>
                                            <?php endif; ?>
                                            <a href="?accion=prestamos&eliminar_prestamo=<?= $prestamo['id'] ?>"
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('¿Eliminar?')">🗑️</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php
                // ========================================
                // FORMULARIO DE PRÉSTAMO
                // ========================================
                elseif ($accion == 'form_prestamo'):
                    $libros_disponibles = $conn->query("SELECT * FROM libros WHERE estado='disponible'")->fetchAll(PDO::FETCH_ASSOC);
                    $usuarios_activos = $conn->query("SELECT * FROM usuarios WHERE estado='activo'")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                    <h2>➕ Nuevo Préstamo</h2>
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" action="?accion=guardar_prestamo">
                                <div class="mb-3">
                                    <label>Libro *</label>
                                    <select name="libro_id" class="form-select" required>
                                        <option value="">Seleccione un libro</option>
                                        <?php foreach($libros_disponibles as $libro): ?>
                                            <option value="<?= $libro['id'] ?>"><?= $libro['titulo'] ?> - <?= $libro['autor'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label>Usuario *</label>
                                    <select name="usuario_id" class="form-select" required>
                                        <option value="">Seleccione un usuario</option>
                                        <?php foreach($usuarios_activos as $usuario): ?>
                                            <option value="<?= $usuario['id'] ?>"><?= $usuario['nombre'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Fecha Préstamo *</label>
                                        <input type="date" name="fecha_prestamo" class="form-control"
                                               value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Fecha Devolución *</label>
                                        <input type="date" name="fecha_devolucion" class="form-control"
                                               value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success">💾 Guardar</button>
                                <a href="?accion=prestamos" class="btn btn-secondary">❌ Cancelar</a>
                            </form>
                        </div>
                    </div>

                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
