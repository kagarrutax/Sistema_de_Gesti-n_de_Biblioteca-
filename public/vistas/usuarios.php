<?php
// Procesar filtros
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : '';

// Obtener usuarios
$usuarios = $usuario->leer();
$num = $usuarios->rowCount();

// Filtrar manualmente si hay criterios de búsqueda
$usuariosFiltrados = [];
while($row = $usuarios->fetch(PDO::FETCH_ASSOC)) {
    $incluir = true;

    if(!empty($search)) {
        $busqueda = strtolower($search);
        $coincide = strpos(strtolower($row['nombre']), $busqueda) !== false ||
                   strpos(strtolower($row['email']), $busqueda) !== false;
        if(!$coincide) $incluir = false;
    }

    if(!empty($tipo) && $row['tipo'] != $tipo) {
        $incluir = false;
    }

    if(!empty($estado) && $row['estado'] != $estado) {
        $incluir = false;
    }

    if($incluir) {
        $usuariosFiltrados[] = $row;
    }
}
$numFiltrados = count($usuariosFiltrados);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-users"></i> Gestión de Usuarios
    </h2>
    <a href="?accion=crear_usuario" class="btn btn-primary">
        <i class="fas fa-plus"></i> Nuevo Usuario
    </a>
</div>

<!-- Filtros -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="accion" value="usuarios">

            <div class="col-md-4">
                <label for="search" class="form-label">Buscar</label>
                <input type="text" class="form-control" id="search" name="search"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Nombre o email">
            </div>

            <div class="col-md-3">
                <label for="tipo" class="form-label">Tipo</label>
                <select class="form-select" id="tipo" name="tipo">
                    <option value="">Todos los tipos</option>
                    <option value="estudiante" <?php echo $tipo == 'estudiante' ? 'selected' : ''; ?>>Estudiante</option>
                    <option value="profesor" <?php echo $tipo == 'profesor' ? 'selected' : ''; ?>>Profesor</option>
                    <option value="administrativo" <?php echo $tipo == 'administrativo' ? 'selected' : ''; ?>>Administrativo</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="estado" class="form-label">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="">Todos los estados</option>
                    <option value="activo" <?php echo $estado == 'activo' ? 'selected' : ''; ?>>Activo</option>
                    <option value="inactivo" <?php echo $estado == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="fas fa-search"></i> Filtrar
                </button>
                <a href="?accion=usuarios" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i> Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de Usuarios -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="fas fa-list"></i> Lista de Usuarios
            <span class="badge bg-primary ms-2"><?php echo $numFiltrados; ?> usuarios</span>
        </h5>
        <div>
            <button class="btn btn-sm btn-outline-secondary" onclick="imprimirTabla()">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="exportarCSV('usuariosTable', 'usuarios.csv')">
                <i class="fas fa-download"></i> Exportar CSV
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if($numFiltrados > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover" id="usuariosTable">
                    <thead class="table-light">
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
                        <?php foreach($usuariosFiltrados as $row): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['nombre']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><?php echo htmlspecialchars($row['telefono'] ?? ''); ?></td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge ';
                                    switch($row['tipo']) {
                                        case 'estudiante':
                                            $badgeClass .= 'bg-info';
                                            break;
                                        case 'profesor':
                                            $badgeClass .= 'bg-warning text-dark';
                                            break;
                                        case 'administrativo':
                                            $badgeClass .= 'bg-secondary';
                                            break;
                                        default:
                                            $badgeClass .= 'bg-light text-dark';
                                    }
                                    ?>
                                    <span class="<?php echo $badgeClass; ?>">
                                        <?php echo ucfirst($row['tipo']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge ';
                                    if($row['estado'] == 'activo') {
                                        $badgeClass .= 'bg-success';
                                    } else {
                                        $badgeClass .= 'bg-danger';
                                    }
                                    ?>
                                    <span class="<?php echo $badgeClass; ?>">
                                        <?php echo ucfirst($row['estado']); ?>
                                    </span>
                                </td>
                                <td data-format-date><?php echo $row['fecha_registro']; ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="?accion=editar_usuario&id=<?php echo $row['id']; ?>"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-danger"
                                                onclick="confirmarEliminacion(<?php echo $row['id']; ?>, 'usuario', '<?php echo addslashes($row['nombre']); ?>')"
                                                title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-users fa-4x mb-3"></i>
                <h4>No se encontraron usuarios</h4>
                <p>
                    <?php if($search || $tipo || $estado): ?>
                        No hay usuarios que coincidan con los filtros aplicados.
                        <a href="?accion=usuarios" class="btn btn-sm btn-outline-primary ms-2">Limpiar filtros</a>
                    <?php else: ?>
                        Aún no hay usuarios registrados en el sistema.
                    <?php endif; ?>
                </p>
                <a href="?accion=crear_usuario" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Agregar Primer Usuario
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
