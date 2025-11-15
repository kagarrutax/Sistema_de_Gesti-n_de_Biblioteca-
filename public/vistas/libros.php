<?php
// Procesar filtros
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoria = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$estado = isset($_GET['estado']) ? $_GET['estado'] : '';

// Obtener libros
$libros = $libro->leer($search, $categoria, $estado);
$num = $libros->rowCount();

// Obtener categorías únicas para el filtro
$query = "SELECT DISTINCT categoria FROM libros WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria";
$stmt = $database->getConnection()->prepare($query);
$stmt->execute();
$categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-book"></i> Gestión de Libros
    </h2>
    <a href="?accion=crear_libro" class="btn btn-primary">
        <i class="fas fa-plus"></i> Nuevo Libro
    </a>
</div>

<!-- Filtros -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="accion" value="libros">

            <div class="col-md-4">
                <label for="search" class="form-label">Buscar</label>
                <input type="text" class="form-control" id="search" name="search"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Título, autor o ISBN">
            </div>

            <div class="col-md-3">
                <label for="categoria" class="form-label">Categoría</label>
                <select class="form-select" id="categoria" name="categoria">
                    <option value="">Todas las categorías</option>
                    <?php foreach($categorias as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo $categoria == $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="estado" class="form-label">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="">Todos los estados</option>
                    <option value="disponible" <?php echo $estado == 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                    <option value="prestado" <?php echo $estado == 'prestado' ? 'selected' : ''; ?>>Prestado</option>
                    <option value="mantenimiento" <?php echo $estado == 'mantenimiento' ? 'selected' : ''; ?>>Mantenimiento</option>
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary me-2">
                    <i class="fas fa-search"></i> Filtrar
                </button>
                <a href="?accion=libros" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i> Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de Libros -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="fas fa-list"></i> Lista de Libros
            <span class="badge bg-primary ms-2"><?php echo $num; ?> libros</span>
        </h5>
        <div>
            <button class="btn btn-sm btn-outline-secondary" onclick="imprimirTabla()">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <button class="btn btn-sm btn-outline-secondary" onclick="exportarCSV('librosTable', 'libros.csv')">
                <i class="fas fa-download"></i> Exportar CSV
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if($num > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover" id="librosTable">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Título</th>
                            <th>Autor</th>
                            <th>ISBN</th>
                            <th>Categoría</th>
                            <th>Estado</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $libros->fetch(PDO::FETCH_ASSOC)): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['titulo']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($row['autor']); ?></td>
                                <td><?php echo htmlspecialchars($row['isbn'] ?? ''); ?></td>
                                <td>
                                    <?php if($row['categoria']): ?>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($row['categoria']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge ';
                                    switch($row['estado']) {
                                        case 'disponible':
                                            $badgeClass .= 'bg-success';
                                            break;
                                        case 'prestado':
                                            $badgeClass .= 'bg-warning text-dark';
                                            break;
                                        case 'mantenimiento':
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
                                <td data-format-date><?php echo $row['fecha_registro']; ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="?accion=editar_libro&id=<?php echo $row['id']; ?>"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-danger"
                                                onclick="confirmarEliminacion(<?php echo $row['id']; ?>, 'libro', '<?php echo addslashes($row['titulo']); ?>')"
                                                title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-book fa-4x mb-3"></i>
                <h4>No se encontraron libros</h4>
                <p>
                    <?php if($search || $categoria || $estado): ?>
                        No hay libros que coincidan con los filtros aplicados.
                        <a href="?accion=libros" class="btn btn-sm btn-outline-primary ms-2">Limpiar filtros</a>
                    <?php else: ?>
                        Aún no hay libros registrados en el sistema.
                    <?php endif; ?>
                </p>
                <a href="?accion=crear_libro" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Agregar Primer Libro
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
