<?php
// Obtener estadísticas
$librosStats = $libro->obtenerEstadisticas();
$prestamosStats = $prestamo->contarPorEstado();
$usuariosActivos = $usuario->contarPorTipo();
?>

<div class="row">
    <!-- Estadísticas de Libros -->
    <div class="col-md-3 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body text-center">
                <i class="fas fa-book fa-3x text-primary mb-3"></i>
                <h4 class="card-title"><?php echo $librosStats['total'] ?? 0; ?></h4>
                <p class="card-text text-muted">Total de Libros</p>
                <div class="row text-center mt-3">
                    <div class="col-6">
                        <small class="text-success">
                            <i class="fas fa-check-circle"></i><br>
                            <?php echo $librosStats['disponibles'] ?? 0; ?> Disponibles
                        </small>
                    </div>
                    <div class="col-6">
                        <small class="text-warning">
                            <i class="fas fa-clock"></i><br>
                            <?php echo $librosStats['prestados'] ?? 0; ?> Prestados
                        </small>
                    </div>
                </div>
            </div>
        </card>
    </div>

    <!-- Estadísticas de Préstamos -->
    <div class="col-md-3 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body text-center">
                <i class="fas fa-exchange-alt fa-3x text-info mb-3"></i>
                <h4 class="card-title">
                    <?php
                    $totalPrestamos = 0;
                    while($row = $prestamosStats->fetch(PDO::FETCH_ASSOC)) {
                        $totalPrestamos += $row['total'];
                    }
                    echo $totalPrestamos;
                    ?>
                </h4>
                <p class="card-text text-muted">Total de Préstamos</p>
                <div class="row text-center mt-3">
                    <div class="col-6">
                        <small class="text-primary">
                            <i class="fas fa-play-circle"></i><br>
                            <?php
                            $prestamosStats->execute();
                            $activos = 0;
                            while($row = $prestamosStats->fetch(PDO::FETCH_ASSOC)) {
                                if($row['estado'] == 'activo') $activos = $row['total'];
                            }
                            echo $activos;
                            ?> Activos
                        </small>
                    </div>
                    <div class="col-6">
                        <small class="text-success">
                            <i class="fas fa-check"></i><br>
                            <?php
                            $prestamosStats->execute();
                            $devueltos = 0;
                            while($row = $prestamosStats->fetch(PDO::FETCH_ASSOC)) {
                                if($row['estado'] == 'devuelto') $devueltos = $row['total'];
                            }
                            echo $devueltos;
                            ?> Devueltos
                        </small>
                    </div>
                </div>
            </div>
        </card>
    </div>

    <!-- Estadísticas de Usuarios -->
    <div class="col-md-3 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body text-center">
                <i class="fas fa-users fa-3x text-success mb-3"></i>
                <h4 class="card-title">
                    <?php
                    $totalUsuarios = 0;
                    while($row = $usuariosActivos->fetch(PDO::FETCH_ASSOC)) {
                        $totalUsuarios += $row['total'];
                    }
                    echo $totalUsuarios;
                    ?>
                </h4>
                <p class="card-text text-muted">Usuarios Activos</p>
                <div class="row text-center mt-3">
                    <?php
                    $usuariosActivos->execute();
                    while($row = $usuariosActivos->fetch(PDO::FETCH_ASSOC)) {
                        $color = 'text-primary';
                        if($row['tipo'] == 'estudiante') $color = 'text-info';
                        elseif($row['tipo'] == 'profesor') $color = 'text-warning';
                        elseif($row['tipo'] == 'administrativo') $color = 'text-secondary';
                        echo "<div class='col-4'>
                                <small class='{$color}'>
                                    <i class='fas fa-user'></i><br>
                                    {$row['total']} " . ucfirst($row['tipo']) . "
                                </small>
                              </div>";
                    }
                    ?>
                </div>
            </div>
        </card>
    </div>

    <!-- Préstamos Vencidos -->
    <div class="col-md-3 mb-4">
        <div class="card stats-card h-100">
            <div class="card-body text-center">
                <i class="fas fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                <h4 class="card-title">
                    <?php
                    $vencidos = $prestamo->leerVencidos();
                    echo $vencidos->rowCount();
                    ?>
                </h4>
                <p class="card-text text-muted">Préstamos Vencidos</p>
                <div class="mt-3">
                    <small class="text-danger">
                        <i class="fas fa-calendar-times"></i>
                        Requieren atención inmediata
                    </small>
                </div>
            </div>
        </card>
    </div>
</div>

<!-- Lista de Préstamos Recientes -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-clock"></i> Préstamos Recientes
                </h5>
                <a href="?accion=prestamos" class="btn btn-sm btn-outline-primary">
                    Ver Todos
                </a>
            </div>
            <div class="card-body">
                <?php
                $prestamosRecientes = $prestamo->leer();
                $contador = 0;
                ?>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Libro</th>
                                <th>Usuario</th>
                                <th>Fecha Préstamo</th>
                                <th>Fecha Devolución</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $prestamosRecientes->fetch(PDO::FETCH_ASSOC) && $contador < 5): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['libro_titulo']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($row['libro_autor']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['usuario_nombre']); ?></td>
                                    <td data-format-date><?php echo $row['fecha_prestamo']; ?></td>
                                    <td data-format-date><?php echo $row['fecha_devolucion_prevista']; ?></td>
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
                                        <?php if($row['estado'] == 'activo'): ?>
                                            <button class="btn btn-sm btn-outline-success"
                                                    onclick="registrarDevolucion(<?php echo $row['id']; ?>, '<?php echo addslashes($row['libro_titulo']); ?>')">
                                                <i class="fas fa-undo"></i> Devolver
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php $contador++; ?>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <?php if($contador == 0): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                        <p>No hay préstamos registrados aún.</p>
                        <a href="?accion=crear_prestamo" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Crear Primer Préstamo
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Accesos Rápidos -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-bolt"></i> Accesos Rápidos
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="?accion=crear_libro" class="btn btn-outline-primary w-100 h-100 d-flex flex-column align-items-center py-4">
                            <i class="fas fa-plus-circle fa-2x mb-2"></i>
                            <span>Agregar Libro</span>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="?accion=crear_usuario" class="btn btn-outline-success w-100 h-100 d-flex flex-column align-items-center py-4">
                            <i class="fas fa-user-plus fa-2x mb-2"></i>
                            <span>Registrar Usuario</span>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="?accion=crear_prestamo" class="btn btn-outline-info w-100 h-100 d-flex flex-column align-items-center py-4">
                            <i class="fas fa-exchange-alt fa-2x mb-2"></i>
                            <span>Nuevo Préstamo</span>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="?accion=prestamos" class="btn btn-outline-warning w-100 h-100 d-flex flex-column align-items-center py-4">
                            <i class="fas fa-list fa-2x mb-2"></i>
                            <span>Ver Préstamos</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
