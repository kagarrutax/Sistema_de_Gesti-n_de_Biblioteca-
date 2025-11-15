<?php
// Determinar si es edición
$esEdicion = isset($_GET['id']) && !empty($_GET['id']);
$libroData = null;

if($esEdicion) {
    $libro->id = $_GET['id'];
    if($libro->buscarPorId()) {
        $libroData = [
            'id' => $libro->id,
            'titulo' => $libro->titulo,
            'autor' => $libro->autor,
            'isbn' => $libro->isbn,
            'editorial' => $libro->editorial,
            'anio_publicacion' => $libro->anio_publicacion,
            'categoria' => $libro->categoria,
            'estado' => $libro->estado
        ];
    } else {
        header("Location: ?accion=libros");
        exit;
    }
}

// Obtener categorías existentes para sugerencias
$query = "SELECT DISTINCT categoria FROM libros WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria";
$stmt = $database->getConnection()->prepare($query);
$stmt->execute();
$categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-book"></i>
        <?php echo $esEdicion ? 'Editar Libro' : 'Nuevo Libro'; ?>
    </h2>
    <a href="?accion=libros" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Volver a Libros
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-edit"></i>
                    Información del Libro
                </h5>
            </div>
            <div class="card-body">
                <form action="procesar_libro.php" method="POST" class="needs-validation" novalidate>
                    <?php if($esEdicion): ?>
                        <input type="hidden" name="id" value="<?php echo $libroData['id']; ?>">
                        <input type="hidden" name="accion" value="editar_libro">
                    <?php else: ?>
                        <input type="hidden" name="accion" value="crear_libro">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="titulo" class="form-label">
                                Título <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="titulo" name="titulo"
                                   value="<?php echo $esEdicion ? htmlspecialchars($libroData['titulo']) : ''; ?>"
                                   required maxlength="255">
                            <div class="invalid-feedback">
                                Por favor ingrese el título del libro.
                            </div>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="anio_publicacion" class="form-label">Año de Publicación</label>
                            <input type="number" class="form-control" id="anio_publicacion" name="anio_publicacion"
                                   value="<?php echo $esEdicion ? htmlspecialchars($libroData['anio_publicacion']) : ''; ?>"
                                   min="1000" max="<?php echo date('Y') + 1; ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="autor" class="form-label">
                                Autor <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="autor" name="autor"
                                   value="<?php echo $esEdicion ? htmlspecialchars($libroData['autor']) : ''; ?>"
                                   required maxlength="100">
                            <div class="invalid-feedback">
                                Por favor ingrese el autor del libro.
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="isbn" class="form-label">ISBN</label>
                            <input type="text" class="form-control" id="isbn" name="isbn"
                                   value="<?php echo $esEdicion ? htmlspecialchars($libroData['isbn']) : ''; ?>"
                                   maxlength="20" placeholder="978-3-16-148410-0">
                            <div class="form-text">
                                Código ISBN-10 o ISBN-13 (opcional)
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editorial" class="form-label">Editorial</label>
                            <input type="text" class="form-control" id="editorial" name="editorial"
                                   value="<?php echo $esEdicion ? htmlspecialchars($libroData['editorial']) : ''; ?>"
                                   maxlength="100">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="categoria" class="form-label">Categoría</label>
                            <input type="text" class="form-control" id="categoria" name="categoria"
                                   value="<?php echo $esEdicion ? htmlspecialchars($libroData['categoria']) : ''; ?>"
                                   maxlength="50" list="categoriasList">
                            <datalist id="categoriasList">
                                <?php foreach($categorias as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="estado" class="form-label">
                            Estado <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="estado" name="estado" required>
                            <option value="">Seleccione un estado</option>
                            <option value="disponible" <?php echo ($esEdicion && $libroData['estado'] == 'disponible') ? 'selected' : ''; ?>>
                                Disponible
                            </option>
                            <option value="prestado" <?php echo ($esEdicion && $libroData['estado'] == 'prestado') ? 'selected' : ''; ?>>
                                Prestado
                            </option>
                            <option value="mantenimiento" <?php echo ($esEdicion && $libroData['estado'] == 'mantenimiento') ? 'selected' : ''; ?>>
                                Mantenimiento
                            </option>
                        </select>
                        <div class="invalid-feedback">
                            Por favor seleccione el estado del libro.
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="?accion=libros" class="btn btn-outline-secondary me-md-2">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            <?php echo $esEdicion ? 'Actualizar Libro' : 'Guardar Libro'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Validación adicional del ISBN
document.getElementById('isbn').addEventListener('blur', function() {
    const isbn = this.value.trim();
    if(isbn && !validarISBN(isbn)) {
        this.setCustomValidity('ISBN inválido. Use formato ISBN-10 o ISBN-13.');
        this.classList.add('is-invalid');
    } else {
        this.setCustomValidity('');
        this.classList.remove('is-invalid');
    }
});

// Auto-formateo del ISBN
document.getElementById('isbn').addEventListener('input', function() {
    let value = this.value.replace(/[^0-9X]/gi, '');
    if(value.length > 13) {
        value = value.substring(0, 13);
    }
    this.value = value;
});
</script>
