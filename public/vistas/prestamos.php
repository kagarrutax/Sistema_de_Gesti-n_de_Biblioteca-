<?php
// Procesar filtros
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : '';

// Obtener préstamos
$prestamos = $prestamo->leer();
$num = $prestamos->rowCount();

// Filtrar manualmente si hay criterios de búsqueda
$prestamosFiltrados = [];
while($row = $prestamos->fetch(PDO::FETCH_ASSOC)) {
    $incluir = true;

    if(!empty($search)) {
        $busqueda = strtolower($search);
        $coincide = strpos(strtolower($row['libro_titulo']), $busqueda) !== false ||
                   strpos(strtolower($row['libro_autor']), $busqueda) !== false ||
                   strpos(strtolower($row['usuario_nombre']), $busqueda) !== false ||
                   strpos(strtolower($row['usuario_email']), $busqueda) !== false;
        if(!$coincide) $incluir = false;
    }

    if(!empty($estado) && $row['estado'] != $estado) {
        $incluir = false;
    }

    if($incluir) {
        $prestamosFiltrados[] = $row;
    }
}
$numFiltrados = count($prestamosFiltrados);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-exchange-alt"></i> Gestión de Préstamos
    </h2>
    <a href="?accion=crear_prestamo" class="btn btn-primary">
        <i class="fas fa-plus"></i> Nuevo Préstamo
    </a>
</div>

<!-- Filtros -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="accion" value="prestamos">

            <div class="col-md-6">
                <label for="search" class="form-label">Buscar</label>
                <input type="text" class="form-control" id="search" name="search"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Libro, autor o usuario">
            </div>

            <div class="col-md-4">
                <label for="estado" class="form-label">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="">Todos los estados</option>
                    <option value="activo" <?php echo $estado == 'activo' ? 'selected' : ''; ?>>Activo</option>
                    <option value="devuelto" <?php echo $estado == 'devuelto' ? 'selected' : ''; ?>>Devuelto</option>
                    <option value="vencido" <?php echo $estado == 'vencido' ? 'selected' : ''; ?>>Vencido</option>
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="fas fa-search"></i> Filtrar
                </button>
                <a href="?accion=prestamos" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i> Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de Préstamos -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="fas fa-list"></i> Lista de Préstamos
            <span class="badge bg-primary ms-2"><?php echo $numFiltrados; ?> préstamos</span>
        </h5>
        <div>
            <button class="btn btn-sm btn-outline-secondary" onclick="imprimirTabla()">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="exportarCSV('prestamosTable', 'prestamos.csv')">
                <i class="fas fa-download"></i> Exportar CSV
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if($numFiltrados > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover" id="prestamosTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Libro</th>
                            <th>Usuario</th>
                            <th>Fecha Préstamo</th>
                            <th>Fecha Devolución Prevista</th>
                            <th>Fecha Devolución Real</th>
                            <th>Estado</th>
                            <th>Días Restantes</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($prestamosFiltrados as $row): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['libro_titulo']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($row['libro_autor']); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['usuario_nombre']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($row['usuario_email']); ?></small>
                                </td>
                                <td data-format-date><?php echo $row['fecha_prestamo']; ?></td>
                                <td data-format-date><?php echo $row['fecha_devolucion_prevista']; ?></td>
                                <td>
                                    <?php if($row['fecha_devolucion_real']): ?>
                                        <span data-format-date><?php echo $row['fecha_devolucion_real']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge ';
                                    switch($row['estado']) {
                                        case 'activo':
                                            $badgeClass .= 'bg-primary';
                                            break;
                                        case 'devuelto':
                                            $badgeClass .= 'bg-success';
                                            break;
                                        case 'vencido':
                                            $badgeClass .= 'bg-danger';
                                            break;
                                        default:
                                            $badgeClass .= 'bg-secondary';
                                    }
                                    ?>
                                    <span class="<?php echo $badgeClass; ?>">
                                        <?php echo ucfirst($row['estado']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    if($row['estado'] == 'activo') {
                                        $fechaPrevista = new DateTime($row['fecha_devolucion_prevista']);
                                        $hoy = new DateTime();
                                        $diferencia = $hoy->diff($fechaPrevista);

                                        if($hoy > $fechaPrevista) {
                                            echo '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> ' . $diferencia->days . ' días vencido</span>';
                                        } else {
                                            echo '<span class="text-success">' . $diferencia->days . ' días restantes</span>';
                                        }
                                    } else {
                                        echo '<span class="text-muted">-</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="?accion=editar_prestamo&id=<?php echo $row['id']; ?>"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if($row['estado'] == 'activo'): ?>
                                            <button class="btn btn-sm btn-outline-success"
                                                    onclick="registrarDevolucion(<?php echo $row['id']; ?>, '<?php echo addslashes($row['libro_titulo']); ?>')"
                                                    title="Registrar Devolución">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline-danger"
                                                onclick="confirmarEliminacion(<?php echo $row['id']; ?>, 'préstamo', 'ID: <?php echo $row['id']; ?>')"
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
                <i class="fas fa-exchange-alt fa-4x mb-3"></i>
                <h4>No se encontraron préstamos</h4>
                <p>
                    <?php if($search || $estado): ?>
                        No hay préstamos que coincidan con los filtros aplicados.
                        <a href="?accion=prestamos" class="btn btn-sm btn-outline-primary ms-2">Limpiar filtros</a>
                    <?php else: ?>
                        Aún no hay préstamos registrados en el sistema.
                    <?php endif; ?>
                </p>
                <a href="?accion=crear_prestamo" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Crear Primer Préstamo
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
