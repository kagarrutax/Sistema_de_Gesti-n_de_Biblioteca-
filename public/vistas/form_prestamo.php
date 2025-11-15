<?php
// Determinar si es edición
$esEdicion = isset($_GET['id']) && !empty($_GET['id']);
$prestamoData = null;

if($esEdicion) {
    $prestamo->id = $_GET['id'];
    if($prestamo->buscarPorId()) {
        $prestamoData = [
            'id' => $prestamo->id,
            'libro_id' => $prestamo->libro_id,
            'usuario_id' => $prestamo->usuario_id,
            'fecha_prestamo' => $prestamo->fecha_prestamo,
            'fecha_devolucion_prevista' => $prestamo->fecha_devolucion_prevista,
            'fecha_devolucion_real' => $prestamo->fecha_devolucion_real,
            'estado' => $prestamo->estado
        ];
    } else {
        header("Location: ?accion=prestamos");
        exit;
    }
}

// Obtener libros disponibles
$librosDisponibles = $libro->leerDisponibles();

// Obtener usuarios activos
$usuariosActivos = $usuario->leer();
$usuariosFiltrados = [];
while($row = $usuariosActivos->fetch(PDO::FETCH_ASSOC)) {
    if($row['estado'] == 'activo') {
        $usuariosFiltrados[] = $row;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-exchange-alt"></i>
        <?php echo $esEdicion ? 'Editar Préstamo' : 'Nuevo Préstamo'; ?>
    </h2>
    <a href="?accion=prestamos" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Volver a Préstamos
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-edit"></i>
                    Información del Préstamo
                </h5>
            </div>
            <div class="card-body">
                <form action="procesar_prestamo.php" method="POST" class="needs-validation" novalidate>
                    <?php if($esEdicion): ?>
                        <input type="hidden" name="id" value="<?php echo $prestamoData['id']; ?>">
                        <input type="hidden" name="accion" value="editar_prestamo">
                    <?php else: ?>
                        <input type="hidden" name="accion" value="crear_prestamo">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="libro_id" class="form-label">
                                Libro <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="libro_id" name="libro_id" required>
                                <option value="">Seleccione un libro</option>
                                <?php while($libroRow = $librosDisponibles->fetch(PDO::FETCH_ASSOC)): ?>
                                    <?php
                                    $selected = '';
                                    if($esEdicion && $prestamoData['libro_id'] == $libroRow['id']) {
                                        $selected = 'selected';
                                    } elseif(!$esEdicion && $libroRow['estado'] == 'disponible') {
                                        // Solo mostrar disponibles para nuevos préstamos
                                    }
                                    ?>
                                    <option value="<?php echo $libroRow['id']; ?>" <?php echo $selected; ?>>
                                        <?php echo htmlspecialchars($libroRow['titulo'] . ' - ' . $libroRow['autor']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <div class="invalid-feedback">
                                Por favor seleccione un libro.
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="usuario_id" class="form-label">
                                Usuario <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="usuario_id" name="usuario_id" required>
                                <option value="">Seleccione un usuario</option>
                                <?php foreach($usuariosFiltrados as $usuarioRow): ?>
                                    <option value="<?php echo $usuarioRow['id']; ?>"
                                            <?php echo ($esEdicion && $prestamoData['usuario_id'] == $usuarioRow['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($usuarioRow['nombre'] . ' (' . $usuarioRow['email'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">
                                Por favor seleccione un usuario.
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fecha_prestamo" class="form-label">
                                Fecha de Préstamo <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="fecha_prestamo" name="fecha_prestamo"
                                   value="<?php echo $esEdicion ? $prestamoData['fecha_prestamo'] : date('Y-m-d'); ?>"
                                   required max="<?php echo date('Y-m-d'); ?>">
                            <div class="invalid-feedback">
                                Por favor ingrese la fecha de préstamo.
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="fecha_devolucion_prevista" class="form-label">
                                Fecha de Devolución Prevista <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control" id="fecha_devolucion_prevista" name="fecha_devolucion_prevista"
                                   value="<?php echo $esEdicion ? $prestamoData['fecha_devolucion_prevista'] : date('Y-m-d', strtotime('+15 days')); ?>"
                                   required>
                            <div class="invalid-feedback">
                                Por favor ingrese la fecha de devolución prevista.
                            </div>
                            <div class="form-text">
                                Período estándar: 15 días
                            </div>
                        </div>
                    </div>

                    <?php if($esEdicion): ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha_devolucion_real" class="form-label">
                                    Fecha de Devolución Real
                                </label>
                                <input type="date" class="form-control" id="fecha_devolucion_real" name="fecha_devolucion_real"
                                       value="<?php echo $prestamoData['fecha_devolucion_real'] ?? ''; ?>"
                                       max="<?php echo date('Y-m-d'); ?>">
                                <div class="form-text">
                                    Dejar vacío si no se ha devuelto aún
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="estado" class="form-label">
                                    Estado <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="estado" name="estado" required>
                                    <option value="activo" <?php echo $prestamoData['estado'] == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                    <option value="devuelto" <?php echo $prestamoData['estado'] == 'devuelto' ? 'selected' : ''; ?>>Devuelto</option>
                                    <option value="vencido" <?php echo $prestamoData['estado'] == 'vencido' ? 'selected' : ''; ?>>Vencido</option>
                                </select>
                                <div class="invalid-feedback">
                                    Por favor seleccione el estado del préstamo.
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="?accion=prestamos" class="btn btn-outline-secondary me-md-2">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            <?php echo $esEdicion ? 'Actualizar Préstamo' : 'Guardar Préstamo'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-calcular fecha de devolución cuando cambia la fecha de préstamo
document.getElementById('fecha_prestamo').addEventListener('change', function() {
    const fechaPrestamo = new Date(this.value);
    fechaPrestamo.setDate(fechaPrestamo.getDate() + 15);

    const year = fechaPrestamo.getFullYear();
    const month = String(fechaPrestamo.getMonth() + 1).padStart(2, '0');
    const day = String(fechaPrestamo.getDate()).padStart(2, '0');

    document.getElementById('fecha_devolucion_prevista').value = `${year}-${month}-${day}`;
});

// Validación de fechas
document.getElementById('fecha_devolucion_prevista').addEventListener('change', function() {
    const fechaPrestamo = new Date(document.getElementById('fecha_prestamo').value);
    const fechaDevolucion = new Date(this.value);

    if(fechaDevolucion <= fechaPrestamo) {
        mostrarNotificacion('La fecha de devolución debe ser posterior a la fecha de préstamo', 'error');
        this.setCustomValidity('La fecha de devolución debe ser posterior a la fecha de préstamo');
    } else {
        this.setCustomValidity('');
    }
});
</script>
