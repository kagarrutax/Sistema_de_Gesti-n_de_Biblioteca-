<?php
// Determinar si es edición
$esEdicion = isset($_GET['id']) && !empty($_GET['id']);
$usuarioData = null;

if($esEdicion) {
    $usuario->id = $_GET['id'];
    if($usuario->buscarPorId()) {
        $usuarioData = [
            'id' => $usuario->id,
            'nombre' => $usuario->nombre,
            'email' => $usuario->email,
            'telefono' => $usuario->telefono,
            'direccion' => $usuario->direccion,
            'tipo' => $usuario->tipo,
            'estado' => $usuario->estado
        ];
    } else {
        header("Location: ?accion=usuarios");
        exit;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-user"></i>
        <?php echo $esEdicion ? 'Editar Usuario' : 'Nuevo Usuario'; ?>
    </h2>
    <a href="?accion=usuarios" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Volver a Usuarios
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-edit"></i>
                    Información del Usuario
                </h5>
            </div>
            <div class="card-body">
                <form action="procesar_usuario.php" method="POST" class="needs-validation" novalidate>
                    <?php if($esEdicion): ?>
                        <input type="hidden" name="id" value="<?php echo $usuarioData['id']; ?>">
                        <input type="hidden" name="accion" value="editar_usuario">
                    <?php else: ?>
                        <input type="hidden" name="accion" value="crear_usuario">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nombre" class="form-label">
                            Nombre Completo <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="nombre" name="nombre"
                               value="<?php echo $esEdicion ? htmlspecialchars($usuarioData['nombre']) : ''; ?>"
                               required maxlength="100">
                        <div class="invalid-feedback">
                            Por favor ingrese el nombre completo del usuario.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">
                            Correo Electrónico <span class="text-danger">*</span>
                        </label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?php echo $esEdicion ? htmlspecialchars($usuarioData['email']) : ''; ?>"
                               required maxlength="100">
                        <div class="invalid-feedback">
                            Por favor ingrese un correo electrónico válido.
                        </div>
                        <div class="form-text">
                            El email debe ser único en el sistema.
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="telefono" name="telefono"
                                   value="<?php echo $esEdicion ? htmlspecialchars($usuarioData['telefono']) : ''; ?>"
                                   maxlength="20" placeholder="+1234567890">
                            <div class="form-text">
                                Formato: +1234567890 o 123-456-7890
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="tipo" class="form-label">
                                Tipo de Usuario <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="tipo" name="tipo" required>
                                <option value="">Seleccione un tipo</option>
                                <option value="estudiante" <?php echo ($esEdicion && $usuarioData['tipo'] == 'estudiante') ? 'selected' : ''; ?>>
                                    Estudiante
                                </option>
                                <option value="profesor" <?php echo ($esEdicion && $usuarioData['tipo'] == 'profesor') ? 'selected' : ''; ?>>
                                    Profesor
                                </option>
                                <option value="administrativo" <?php echo ($esEdicion && $usuarioData['tipo'] == 'administrativo') ? 'selected' : ''; ?>>
                                    Administrativo
                                </option>
                            </select>
                            <div class="invalid-feedback">
                                Por favor seleccione el tipo de usuario.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="direccion" class="form-label">Dirección</label>
                        <textarea class="form-control" id="direccion" name="direccion"
                                  rows="3" maxlength="500"><?php echo $esEdicion ? htmlspecialchars($usuarioData['direccion']) : ''; ?></textarea>
                        <div class="form-text">
                            Dirección completa del usuario (opcional)
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="estado" class="form-label">
                            Estado <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="estado" name="estado" required>
                            <option value="">Seleccione un estado</option>
                            <option value="activo" <?php echo (!$esEdicion || $usuarioData['estado'] == 'activo') ? 'selected' : ''; ?>>
                                Activo
                            </option>
                            <option value="inactivo" <?php echo ($esEdicion && $usuarioData['estado'] == 'inactivo') ? 'selected' : ''; ?>>
                                Inactivo
                            </option>
                        </select>
                        <div class="invalid-feedback">
                            Por favor seleccione el estado del usuario.
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="?accion=usuarios" class="btn btn-outline-secondary me-md-2">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            <?php echo $esEdicion ? 'Actualizar Usuario' : 'Guardar Usuario'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Validación adicional del email
document.getElementById('email').addEventListener('blur', function() {
    const email = this.value.trim();
    if(email && !validarEmail(email)) {
        this.setCustomValidity('Por favor ingrese un correo electrónico válido.');
        this.classList.add('is-invalid');
    } else {
        this.setCustomValidity('');
        this.classList.remove('is-invalid');
    }
});

// Formateo automático del teléfono
document.getElementById('telefono').addEventListener('input', function() {
    let value = this.value.replace(/[^\d+\-\s\(\)]/g, '');
    if(value.length > 20) {
        value = value.substring(0, 20);
    }
    this.value = value;
});
</script>
